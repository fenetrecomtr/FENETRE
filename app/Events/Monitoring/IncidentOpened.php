<?php

namespace App\Events\Monitoring;

use App\Models\Monitoring\MonitoringIncident;
use Illuminate\Foundation\Events\Dispatchable;

/** İzleme motoru bir olay açtı (izleyici sağlıksız duruma onaylı geçti). */
final class IncidentOpened
{
    use Dispatchable;

    public function __construct(public readonly MonitoringIncident $incident) {}
}
