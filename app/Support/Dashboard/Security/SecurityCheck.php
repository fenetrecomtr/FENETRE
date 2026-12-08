<?php

namespace App\Support\Dashboard\Security;

use App\Support\Dashboard\Rows\SecurityAlert;

/** Tek bir güvenlik denetimi: sorun varsa uyarı, yoksa (ya da denetlenemiyorsa) null döner. */
interface SecurityCheck
{
    public function evaluate(): ?SecurityAlert;
}
