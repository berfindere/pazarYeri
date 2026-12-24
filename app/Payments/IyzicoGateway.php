<?php

namespace App\Payments;

use App\Models\CheckoutAttempt;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Support\Str;
use Iyzipay\ApiResource;
use Iyzipay\Curl;
use Iyzipay\DefaultHttpClient;
use Iyzipay\Model\Address;
use Iyzipay\Model\AmountBaseRefund;
use Iyzipay\Model\BasketItem;
use Iyzipay\Model\BasketItemType;
use Iyzipay\Model\Buyer;
use Iyzipay\Model\Cancel;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Currency;
use Iyzipay\Model\Locale;
use Iyzipay\Model\PaymentGroup;
use Iyzipay\Options;
use Iyzipay\Request\AmountBaseRefundRequest;
use Iyzipay\Request\CreateCancelRequest;
use Iyzipay\Request\CreateCheckoutFormInitializeRequest;
use Iyzipay\Request\RetrieveCheckoutFormRequest;

/**
 * iyzico ödeme formu: kart bilgisi iyzico'nun sayfasında girilir, bize hiç ulaşmaz.
 */
class IyzicoGateway implements PaymentGateway
{
    private const COUNTRY = 'Turkey';

    // iyzico alıcı için kimlik no ister; müşteriden almadığımız için belgelerdeki gibi sabit değer gönderilir.
    private const IDENTITY_NUMBER = '11111111111';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $secretKey,
        private readonly string $baseUrl,
    ) {}

    public function name(): string
    {
        return 'iyzico';
    }

    public function start(CheckoutAttempt $attempt, string $callbackUrl, string $ip): PaymentSession
    {
        $items = $this->basketItems($attempt);

        $request = new CreateCheckoutFormInitializeRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId($attempt->idempotency_key);
        $request->setBasketId((string) $attempt->id);
        $request->setPaymentGroup(PaymentGroup::PRODUCT);
        $request->setCurrency(Currency::TL);
        // price sepetin indirimsiz toplamı (ürünler + kargo), paidPrice karttan çekilecek tutardır.
        $request->setPrice(Money::toDecimal(Money::toKurus($attempt->subtotal) + Money::toKurus($attempt->shipping)));
        $request->setPaidPrice($attempt->total);
        $request->setEnabledInstallments([1]);
        $request->setCallbackUrl($callbackUrl);
        $request->setBuyer($this->buyer($attempt, $ip));
        $request->setShippingAddress($this->address($attempt));
        $request->setBillingAddress($this->address($attempt));
        $request->setBasketItems($items);

        $response = CheckoutFormInitialize::create($request, $this->options());
        $this->ensureReached($response);

        if ($response->getStatus() !== 'success' || ! $response->getToken() || ! $response->getPaymentPageUrl()) {
            report(new PaymentException("iyzico ödeme başlatmadı: {$response->getErrorCode()} {$response->getErrorMessage()}"));

            throw new PaymentException('Ödeme sayfası açılamadı. Lütfen biraz sonra tekrar deneyin.');
        }

        return new PaymentSession($response->getToken(), $response->getPaymentPageUrl());
    }

    public function result(CheckoutAttempt $attempt): PaymentResult
    {
        $request = new RetrieveCheckoutFormRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId($attempt->idempotency_key);
        $request->setToken($attempt->provider_token);

        $response = CheckoutForm::retrieve($request, $this->options());
        $this->ensureReached($response);

        $paid = $response->getStatus() === 'success'
            && $response->getPaymentStatus() === 'SUCCESS'
            && (string) $response->getBasketId() === (string) $attempt->id;

        return new PaymentResult(
            successful: $paid,
            transactionId: $paid ? (string) $response->getPaymentId() : null,
            amount: $paid ? Money::toKurus((string) $response->getPaidPrice()) : 0,
            error: $paid ? null : ($response->getErrorMessage() ?: 'Ödeme tamamlanmadı.'),
            raw: (array) json_decode((string) $response->getRawResult(), true),
        );
    }

    public function refund(CheckoutAttempt $attempt, PaymentResult $payment): bool
    {
        $request = new CreateCancelRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId($attempt->idempotency_key);
        $request->setPaymentId($payment->transactionId);
        $request->setIp('127.0.0.1');

        return Cancel::create($request, $this->options())->getStatus() === 'success';
    }

    public function refundPartially(Payment $payment, int $amount): bool
    {
        $request = new AmountBaseRefundRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId((string) $payment->id);
        $request->setPaymentId((string) $payment->transaction_id);
        $request->setPrice((float) Money::toDecimal($amount));
        $request->setIp('127.0.0.1');

        $response = AmountBaseRefund::create($request, $this->options());

        if ($response->getStatus() !== 'success') {
            report(new PaymentException("iyzico iadeyi kabul etmedi: {$response->getErrorCode()} {$response->getErrorMessage()}"));

            return false;
        }

        return true;
    }

    private function options(): Options
    {
        if ($this->apiKey === '' || $this->secretKey === '') {
            throw new PaymentException('Ödeme sistemi henüz ayarlanmadı.');
        }

        $options = new Options;
        $options->setApiKey($this->apiKey);
        $options->setSecretKey($this->secretKey);
        $options->setBaseUrl($this->baseUrl);

        return $options;
    }

    /**
     * Paket, bağlantı hatasında istisna atmaz; boş yanıt döner.
     */
    private function ensureReached(ApiResource $response): void
    {
        if (! $response->getRawResult()) {
            throw new PaymentException('Ödeme kuruluşuna ulaşılamadı. Lütfen biraz sonra tekrar deneyin.');
        }
    }

    /**
     * Paketin varsayılan isteğinde süre sınırı yoktur; sayfa sonsuza dek beklemesin.
     */
    public static function httpClient(): DefaultHttpClient
    {
        return new DefaultHttpClient(new class extends Curl
        {
            /**
             * @param  string  $url
             * @param  array<int, mixed>  $options
             */
            public function exec($url, $options): string|bool
            {
                return parent::exec($url, $options + [CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30]);
            }
        });
    }

    private function buyer(CheckoutAttempt $attempt, string $ip): Buyer
    {
        $user = $attempt->user ?? throw new PaymentException('Kullanıcı bulunamadı.');

        $buyer = new Buyer;
        $buyer->setId((string) $user->id);
        $buyer->setName(Str::beforeLast($user->name, ' '));
        $buyer->setSurname(Str::afterLast($user->name, ' '));
        $buyer->setEmail($user->email);
        $buyer->setIdentityNumber(self::IDENTITY_NUMBER);
        $buyer->setRegistrationAddress($this->addressLine($attempt));
        $buyer->setCity($attempt->address['city']);
        $buyer->setCountry(self::COUNTRY);
        $buyer->setIp($ip);

        return $buyer;
    }

    private function address(CheckoutAttempt $attempt): Address
    {
        $address = new Address;
        $address->setContactName($attempt->user?->name);
        $address->setAddress($this->addressLine($attempt));
        $address->setCity($attempt->address['city']);
        $address->setCountry(self::COUNTRY);

        return $address;
    }

    private function addressLine(CheckoutAttempt $attempt): string
    {
        return "{$attempt->address['full_address']}, {$attempt->address['district']}";
    }

    /**
     * Satırların toplamı price değerine eşit olmalıdır; kargo da ayrı satır olarak gider.
     *
     * @return array<int, BasketItem>
     */
    private function basketItems(CheckoutAttempt $attempt): array
    {
        $items = [];

        foreach ($attempt->lines as $line) {
            $items[] = $this->basketItem(
                "V{$line['variant_id']}",
                $line['product_name'],
                $line['category'],
                Money::toKurus($line['price']) * $line['quantity'],
            );
        }

        foreach ($attempt->seller_shipping as $sellerId => $shipping) {
            if (Money::toKurus($shipping) > 0) {
                $items[] = $this->basketItem("K{$sellerId}", 'Kargo', 'Kargo', Money::toKurus($shipping));
            }
        }

        return $items;
    }

    private function basketItem(string $id, string $name, string $category, int $kurus): BasketItem
    {
        $item = new BasketItem;
        $item->setId($id);
        $item->setName($name);
        $item->setCategory1($category);
        $item->setItemType(BasketItemType::PHYSICAL);
        $item->setPrice(Money::toDecimal($kurus));

        return $item;
    }
}
