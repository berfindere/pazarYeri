<?php

use App\Services\RefundCalculator;

test('kupon indirimi iade edilen ürünün payı kadar düşülür', function (int $amount, int $subtotal, int $discount, int $expected) {
    expect((new RefundCalculator)->calculate($amount, $subtotal, $discount))->toBe($expected);
})->with([
    'kuponsuz' => [40000, 100000, 0, 40000],
    'yarısı iade' => [50000, 100000, 10000, 45000],
    'tamamı iade' => [100000, 100000, 10000, 90000],
    'kuruşa yuvarlanır' => [3333, 10000, 1000, 3000],
    'boş sipariş' => [0, 0, 0, 0],
]);
