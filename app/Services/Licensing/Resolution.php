<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\LicenseVerdict;
use App\Models\License;
use App\Models\LicenseActivation;

/** `LicenseResolver` çıktısı: bulunan lisans/bağ ve ERP'ye bildirilecek sonuç. */
final readonly class Resolution
{
    public function __construct(
        public LicenseVerdict $verdict,
        public ?License $license = null,
        public ?LicenseActivation $activation = null,
    ) {}

    public function isActive(): bool
    {
        return $this->verdict === LicenseVerdict::Active;
    }
}
