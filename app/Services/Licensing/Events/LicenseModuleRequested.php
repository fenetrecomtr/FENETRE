<?php

namespace App\Services\Licensing\Events;

use App\Models\LicenseModuleRequest;

/** ERP kurulumu yeni bir modül talebi açtı (tekrar eden çağrılar olay üretmez). Bildirim katmanı dinler. */
final readonly class LicenseModuleRequested
{
    public function __construct(public LicenseModuleRequest $request) {}
}
