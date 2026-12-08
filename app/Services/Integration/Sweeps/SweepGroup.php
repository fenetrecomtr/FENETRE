<?php

namespace App\Services\Integration\Sweeps;

/** Tarama grubu: zamanlayıcı her grubu kendi aralığında çalıştırır (`integration:sweep --group=...`). */
enum SweepGroup: string
{
    /** Her on dakikada: hızlı sinyaller (hata oranı, devre dışı uç nokta, kötüye kullanım). */
    case Frequent = 'frequent';

    /** Saatte bir: dış servise sorgu gerektiren denetimler (SMS bakiyesi). */
    case Hourly = 'hourly';

    /** Günde bir: tarih tabanlı hatırlatmalar ve site denetimleri. */
    case Daily = 'daily';
}
