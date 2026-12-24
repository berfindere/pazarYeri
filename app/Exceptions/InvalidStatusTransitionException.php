<?php

namespace App\Exceptions;

use App\Enums\SubOrderStatus;
use RuntimeException;

class InvalidStatusTransitionException extends RuntimeException
{
    public static function between(SubOrderStatus $from, SubOrderStatus $to): self
    {
        return new self("Sipariş \"{$from->label()}\" durumundan \"{$to->label()}\" durumuna geçirilemez.");
    }
}
