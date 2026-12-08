<?php

namespace App\Services\Support\Erp;

use App\Models\License;
use App\Models\LicenseActivation;

/** Doğrulanmış ERP isteğinin lisans bağlamı: yalnız etkin ve alan adına bağlı lisanslar bu nesneyi üretir. */
final readonly class ErpLicenseContext
{
    public function __construct(
        public License $license,
        public LicenseActivation $activation,
        public string $ip,
    ) {}
}
