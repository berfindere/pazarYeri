<?php

use App\Services\CommissionCalculator;

test('komisyon satır tutarının yüzdesidir ve kuruşa yuvarlanır', function (int $amount, string $rate, int $expected) {
    expect((new CommissionCalculator)->calculate($amount, $rate))->toBe($expected);
})->with([
    'elektronik %8' => [100000, '8.00', 8000],
    'giyim %15' => [19990, '15.00', 2999],
    'ondalıklı oran' => [10000, '12.50', 1250],
    'sıfır oran' => [10000, '0', 0],
]);
