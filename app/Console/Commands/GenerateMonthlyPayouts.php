<?php

namespace App\Console\Commands;

use App\Actions\Payout\GeneratePayouts;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use InvalidArgumentException;

class GenerateMonthlyPayouts extends Command
{
    protected $signature = 'payouts:generate {month? : Ay, ör. 2026-11. Boşsa geçen ay}';

    protected $description = 'Satıcıların aylık hakedişlerini oluşturur';

    public function handle(GeneratePayouts $generatePayouts): int
    {
        $month = $this->argument('month');

        if ($month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1) {
            throw new InvalidArgumentException('Ay 2026-11 biçiminde olmalıdır.');
        }

        $date = $month === null ? CarbonImmutable::now()->subMonthNoOverflow() : CarbonImmutable::parse("{$month}-01");

        $this->info("{$date->format('Y-m')}: {$generatePayouts->handle($date)} hakediş yazıldı.");

        return self::SUCCESS;
    }
}
