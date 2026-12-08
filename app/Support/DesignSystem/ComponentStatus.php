<?php

namespace App\Support\DesignSystem;

/** Bileşenin olgunluk durumu (manifest). */
enum ComponentStatus: string
{
    /** Kullanımda ve sözleşmesi kararlı. */
    case Stable = 'stable';

    /** Envanterde bilinçli tutulur; henüz bir sayfa kullanmaz. */
    case Reserve = 'reserve';

    /** Sözleşmesi değişebilir. */
    case Experimental = 'experimental';

    /** Yeni kullanım yazılmaz; yerine geçen bileşen zorunlu belirtilir. */
    case Deprecated = 'deprecated';
}
