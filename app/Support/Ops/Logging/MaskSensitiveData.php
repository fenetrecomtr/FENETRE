<?php

namespace App\Support\Ops\Logging;

use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;

/**
 * Günlük kanalına gizli veri maskeleyicisini ekleyen `tap` sınıfı.
 * Kanal tanımında `'tap' => [MaskSensitiveData::class]` olarak kullanılır.
 */
final class MaskSensitiveData
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor(SensitiveDataProcessor::fromConfig());
        }
    }
}
