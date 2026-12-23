<?php

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Services\CartCalculator;
use App\Support\Cart\CartLine;
use App\Support\Cart\CartTotals;

// Tutarlar kuruştur: kargo 49,90 TL, 300 TL ve üzeri ücretsiz.
function calculate(array $lines, ?Coupon $coupon = null): CartTotals
{
    return (new CartCalculator(shippingFee: 4990, freeShippingFrom: 30000))->calculate($lines, $coupon);
}

function coupon(CouponType $type, string $value, string $minTotal = '0'): Coupon
{
    return new Coupon(['type' => $type, 'value' => $value, 'min_total' => $minTotal]);
}

test('ara toplam adet ile fiyatın çarpımıdır', function () {
    $totals = calculate([new CartLine(1, 1999, 3), new CartLine(1, 500, 2)]);

    expect($totals->subtotal)->toBe(6997);
});

test('sınırın altındaki satıcı için kargo eklenir', function () {
    $totals = calculate([new CartLine(1, 29999, 1)]);

    expect($totals->shipping)->toBe(4990)->and($totals->total)->toBe(34989);
});

test('tam sınırda kargo ücretsizdir', function () {
    expect(calculate([new CartLine(1, 30000, 1)])->shipping)->toBe(0);
});

test('kargo her satıcı için ayrı hesaplanır', function () {
    $totals = calculate([new CartLine(1, 40000, 1), new CartLine(2, 10000, 1), new CartLine(3, 5000, 2)]);

    expect($totals->sellerShipping)->toBe([1 => 0, 2 => 4990, 3 => 4990])
        ->and($totals->shipping)->toBe(9980)
        ->and($totals->total)->toBe(69980);
});

test('yüzde kupon yalnızca ürün tutarına uygulanır', function () {
    $totals = calculate([new CartLine(1, 20000, 1)], coupon(CouponType::Percent, '10'));

    expect($totals->discount)->toBe(2000)->and($totals->total)->toBe(20000 - 2000 + 4990);
});

test('yüzde indirimi kuruşa yuvarlanır', function () {
    expect(calculate([new CartLine(1, 3333, 1)], coupon(CouponType::Percent, '15'))->discount)->toBe(500);
});

test('tutar kuponu ürün tutarını aşamaz', function () {
    $totals = calculate([new CartLine(1, 3000, 1)], coupon(CouponType::Amount, '50'));

    expect($totals->discount)->toBe(3000)->and($totals->total)->toBe(4990);
});

test('minimum sepet tutarının altında indirim yapılmaz', function () {
    $coupon = coupon(CouponType::Amount, '50', '500');

    expect(calculate([new CartLine(1, 49999, 1)], $coupon)->discount)->toBe(0)
        ->and(calculate([new CartLine(1, 50000, 1)], $coupon)->discount)->toBe(5000);
});

test('boş sepetin toplamı sıfırdır', function () {
    expect(calculate([])->total)->toBe(0);
});
