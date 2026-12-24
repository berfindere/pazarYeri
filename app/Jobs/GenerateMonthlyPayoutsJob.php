<?php

namespace App\Jobs;

use App\Actions\Payout\GeneratePayouts;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Geçen ayın hakediş raporu; satıcı sayısı artınca uzun sürebileceği için kuyrukta çalışır.
 */
class GenerateMonthlyPayoutsJob implements ShouldQueue
{
    use Queueable;

    public function handle(GeneratePayouts $generatePayouts): void
    {
        $generatePayouts->handle(CarbonImmutable::now()->subMonthNoOverflow());
    }
}
