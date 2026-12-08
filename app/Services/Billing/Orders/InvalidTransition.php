<?php

namespace App\Services\Billing\Orders;

use BackedEnum;
use LogicException;

/** Durum makinesinde izin verilmeyen geçiş denendi. */
final class InvalidTransition extends LogicException
{
    public function __construct(BackedEnum $from, BackedEnum $to)
    {
        parent::__construct(sprintf('%s: "%s" durumundan "%s" durumuna geçilemez.', class_basename($from), $from->value, $to->value));
    }
}
