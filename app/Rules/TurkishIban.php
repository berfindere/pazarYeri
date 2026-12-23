<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * TR ile başlayan 26 karakterli IBAN; kontrol basamakları mod 97 ile doğrulanır.
 */
class TurkishIban implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^TR\d{24}$/', $value) !== 1 || ! $this->hasValidChecksum($value)) {
            $fail('Geçerli bir TR IBAN numarası girin.');
        }
    }

    private function hasValidChecksum(string $iban): bool
    {
        // İlk dört karakter sona alınır, harfler sayıya çevrilir (T=29, R=27).
        $number = substr($iban, 4).'2927'.substr($iban, 2, 2);
        $remainder = 0;

        foreach (str_split($number) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return $remainder === 1;
    }
}
