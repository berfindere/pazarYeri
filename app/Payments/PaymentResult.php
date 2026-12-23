<?php

namespace App\Payments;

final readonly class PaymentResult
{
    /**
     * @param  int  $amount  tahsil edilen tutar (kuruş)
     * @param  array<string, mixed>  $raw  sağlayıcının yanıtı
     */
    public function __construct(
        public bool $successful,
        public ?string $transactionId = null,
        public int $amount = 0,
        public ?string $error = null,
        public array $raw = [],
    ) {}
}
