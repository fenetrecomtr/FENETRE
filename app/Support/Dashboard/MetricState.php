<?php

namespace App\Support\Dashboard;

/** Bir ölçümün durumu: kaynak yok, değer var veya kaynak var ama kayıt yok. */
enum MetricState: string
{
    /** Veri kaynağı (modül/tablo) henüz yok veya okunamıyor; arayüz "Henüz veri yok" gösterir. */
    case Unavailable = 'unavailable';

    /** Ölçüm hesaplandı; değer sıfır dahil gerçektir. */
    case Value = 'value';

    /** Kaynak var ama gösterilecek kayıt yok (boş liste). */
    case Empty = 'empty';
}
