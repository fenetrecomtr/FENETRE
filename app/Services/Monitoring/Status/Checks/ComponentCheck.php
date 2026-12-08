<?php

namespace App\Services\Monitoring\Status\Checks;

use App\Enums\Monitoring\HealthState;

/**
 * Bir durum sayfası bileşeninin kendi iç denetimi. Dış ağa çıkmaz; yalnız ürünün kendi bağımlılıklarını
 * (veritabanı, önbellek, dosya sistemi, yapılandırma) ölçer. Sonuç `Up`, `Degraded` ya da `Down` olur.
 */
interface ComponentCheck
{
    public function evaluate(): HealthState;
}
