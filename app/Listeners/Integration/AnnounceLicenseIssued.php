<?php

namespace App\Listeners\Integration;

use App\Models\License;
use App\Services\Integration\Signals\LicenseSignals;

/**
 * Yeni lisans kaydında müşteriye "lisansınız hazır" bildirimi gönderir. Model olayı dinleyicisidir
 * (`LicensingServiceProvider` kaydeder); metot adı `handle*` olmadığından olay keşfine girmez.
 */
final class AnnounceLicenseIssued
{
    public function __construct(private readonly LicenseSignals $signals) {}

    public function whenCreated(License $license): void
    {
        $this->signals->issued($license);
    }
}
