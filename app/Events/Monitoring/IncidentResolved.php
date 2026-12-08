<?php

namespace App\Events\Monitoring;

use App\Models\Monitoring\MonitoringIncident;
use Illuminate\Foundation\Events\Dispatchable;

/** Bir olay çözüldü (düzelme, bakım/duraklatma ya da kurulumun silinmesi). */
final class IncidentResolved
{
    use Dispatchable;

    public function __construct(public readonly MonitoringIncident $incident) {}
}
