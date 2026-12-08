<?php

namespace App\Enums\Monitoring;

/** Özet dilimi: saatlik veya günlük. */
enum RollupGranularity: string
{
    case Hour = 'hour';
    case Day = 'day';
}
