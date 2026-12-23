<?php

use App\Models\CheckoutAttempt;
use App\Models\User;
use App\Payments\IyzicoGateway;
use App\Payments\PaymentException;
use App\Payments\PaymentResult;
use Iyzipay\ApiResource;
use Iyzipay\Curl;
use Iyzipay\DefaultHttpClient;

/**
 * iyzico'ya giden istekleri yakalar ve hazır yanıt döndürür.
 */
class FakeIyzicoCurl extends Curl
{
    /** @var array<int, array{url: string, body: array<string, mixed>}> */
    public array $requests = [];

    public function __construct(private readonly string|false $response) {}

    public function exec($url, $options): string|bool
    {
        $this->requests[] = ['url' => $url, 'body' => json_decode($options[CURLOPT_POSTFIELDS], true)];

        return $this->response;
    }
}

function fakeIyzico(array|false $response): FakeIyzicoCurl
{
    $curl = new FakeIyzicoCurl($response === false ? false : json_encode($response));
    ApiResource::setHttpClient(new DefaultHttpClient($curl));

    return $curl;
}

beforeEach(function () {
    $this->gateway = new IyzicoGateway('anahtar', 'gizli', 'https://sandbox-api.iyzipay.com');
    $this->attempt = CheckoutAttempt::query()->create([
        'idempotency_key' => (string) Str::uuid(),
        'user_id' => User::factory()->create(['name' => 'Ayşe Nur Yılmaz'])->id,
        'provider' => 'iyzico',
        'address' => ['title' => 'Ev', 'city' => 'İzmir', 'district' => 'Bornova', 'full_address' => 'Örnek Sok. 1'],
        'lines' => [
            ['variant_id' => 1, 'seller_id' => 1, 'product_name' => 'Kupa', 'category' => 'Mutfak', 'price' => '100.10', 'quantity' => 2, 'commission_rate' => '10'],
            ['variant_id' => 2, 'seller_id' => 2, 'product_name' => 'Masa', 'category' => 'Ev', 'price' => '500.00', 'quantity' => 1, 'commission_rate' => '10'],
        ],
        'seller_shipping' => [1 => '49.90', 2 => '0.00'],
        'subtotal' => '700.20', 'discount' => '70.02', 'shipping' => '49.90', 'total' => '680.08',
    ]);
});

afterEach(fn () => ApiResource::setHttpClient(IyzicoGateway::httpClient()));

test('ödeme isteği sepetle tutarlıdır', function () {
    $curl = fakeIyzico(['status' => 'success', 'token' => 'jeton', 'paymentPageUrl' => 'https://sandbox-cpp.iyzipay.com?token=jeton']);

    $session = $this->gateway->start($this->attempt, 'https://site.test/odeme/donus', '1.2.3.4');
    $body = $curl->requests[0]['body'];

    expect($session->token)->toBe('jeton')
        ->and((float) $body['price'])->toBe(750.10)
        ->and((float) $body['paidPrice'])->toBe(680.08)
        // iyzico, satırların toplamı price ile aynı değilse isteği reddeder
        ->and(round(array_sum(array_map(floatval(...), array_column($body['basketItems'], 'price'))), 2))->toBe(750.10)
        ->and($body['basketItems'])->toHaveCount(3)
        ->and($body['buyer']['name'])->toBe('Ayşe Nur')
        ->and($body['buyer']['surname'])->toBe('Yılmaz')
        ->and($body['callbackUrl'])->toBe('https://site.test/odeme/donus');
});

test('ödeme sonucu yalnızca başarılı ve bu sepete aitse kabul edilir', function (array $changes, bool $expected) {
    fakeIyzico(['status' => 'success', 'paymentStatus' => 'SUCCESS', 'paymentId' => '123', 'paidPrice' => 680.08, 'basketId' => (string) $this->attempt->id, ...$changes]);

    $result = $this->gateway->result($this->attempt);

    expect($result->successful)->toBe($expected)->and($result->amount)->toBe($expected ? 68008 : 0);
})->with([
    'başarılı' => [[], true],
    'kart reddedildi' => [['paymentStatus' => 'FAILURE'], false],
    'istek hatalı' => [['status' => 'failure', 'errorMessage' => 'Hata'], false],
    'başka sepet' => [['basketId' => '999999'], false],
]);

test('iade isteği ödeme numarasıyla gider', function () {
    $curl = fakeIyzico(['status' => 'success']);

    expect($this->gateway->refund($this->attempt, new PaymentResult(true, '123')))->toBeTrue()
        ->and($curl->requests[0]['body']['paymentId'])->toBe('123');
});

test('iyzico yanıt vermezse anlaşılır hata döner', function () {
    fakeIyzico(false);

    $this->gateway->start($this->attempt, 'https://site.test', '1.2.3.4');
})->throws(PaymentException::class, 'ulaşılamadı');

test('anahtar girilmemişse istek gönderilmez', function () {
    (new IyzicoGateway('', '', 'https://sandbox-api.iyzipay.com'))->start($this->attempt, 'https://site.test', '1.2.3.4');
})->throws(PaymentException::class, 'henüz ayarlanmadı');
