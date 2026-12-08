<?php

namespace App\Services\Integration\Sweeps;

use Carbon\CarbonImmutable;

/**
 * Bir olayın "tarih/eşik tabanlı" tetikleyicisi: alan sınıfları kendiliğinden olay yaymadığında (süre dolması,
 * vade geçmesi, oran aşımı) zamanlanmış tarama koşulu denetler ve katalog olayını `*Signals` üzerinden gönderir.
 * Her tarama tekrar çalıştırılabilir (idempotent) olmalıdır: tekrarı tekilleştirme anahtarı bastırır.
 */
interface Sweep
{
    /** Taramanın çalıştığı zamanlama grubu. */
    public function group(): SweepGroup;

    /** Komut çıktısında ve günlükte görünen kararlı ad. */
    public function name(): string;

    /** Taramayı çalıştırır; gönderilmeye çalışılan bildirim sayısını döndürür. */
    public function run(CarbonImmutable $now): int;
}
