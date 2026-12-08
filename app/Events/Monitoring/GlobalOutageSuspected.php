<?php

namespace App\Events\Monitoring;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Bir denetim turunda izleyicilerin çoğu aynı anda başarısız oldu: sorun büyük olasılıkla bu sunucunun
 * çıkışında (DNS/ağ). Tur sonuçları yok sayılır, kurulumlar kapalı ilan edilmez.
 */
final class GlobalOutageSuspected
{
    use Dispatchable;

    public function __construct(
        public readonly int $failed,
        public readonly int $total,
        public readonly int $streak,
    ) {}
}
