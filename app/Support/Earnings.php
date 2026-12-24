<?php

namespace App\Support;

/**
 * Satıcının kazancı (kuruş).
 */
final readonly class Earnings
{
    public int $net;

    public function __construct(
        public int $gross,
        public int $commission,
    ) {
        $this->net = $gross - $commission;
    }
}
