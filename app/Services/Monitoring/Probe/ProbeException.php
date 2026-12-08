<?php

namespace App\Services\Monitoring\Probe;

use App\Enums\Monitoring\ProbeFailure;
use RuntimeException;

/** Bir denetimin hedefe ulaşmadan durdurulmasının nedeni (geçersiz hedef, engellenen adres, DNS hatası...). */
final class ProbeException extends RuntimeException
{
    public function __construct(public readonly ProbeFailure $failure, string $message = '')
    {
        parent::__construct($message !== '' ? $message : $failure->value);
    }
}
