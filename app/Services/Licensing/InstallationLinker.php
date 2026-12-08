<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\ActivationStatus;
use App\Models\Installation;
use App\Models\License;
use App\Models\LicenseActivation;

/**
 * Aktivasyonu müşterinin kurulum kaydına bağlar (izleme bu bağdan beslenir). Müşterinin aynı alan adlı,
 * aktif bağı olmayan bir kurulumu varsa o kullanılır; yoksa alan adıyla yeni kurulum açılır.
 */
final class InstallationLinker
{
    public function link(License $license, LicenseActivation $activation): Installation
    {
        if ($activation->installation_id !== null) {
            return $activation->installation;
        }

        $installation = $license->customer->installations()
            ->where('domain', $activation->domain)
            ->whereDoesntHave('activations', fn ($query) => $query->where('status', ActivationStatus::Active))
            ->first()
            ?? $license->customer->installations()->create([
                'label' => $activation->domain,
                'domain' => $activation->domain,
            ]);

        $activation->forceFill(['installation_id' => $installation->getKey()])->saveQuietly();

        return $installation;
    }
}
