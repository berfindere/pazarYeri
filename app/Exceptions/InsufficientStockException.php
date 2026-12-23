<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public static function for(string $productName): self
    {
        return new self("{$productName} siz öderken tükendi.");
    }
}
