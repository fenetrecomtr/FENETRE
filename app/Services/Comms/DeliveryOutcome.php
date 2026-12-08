<?php

namespace App\Services\Comms;

/** Bir gönderim denemesinin sonucu; kuyruk işi buna göre yeniden dener ya da bırakır. */
enum DeliveryOutcome
{
    /** Taşıyıcı mesajı kabul etti. */
    case Sent;

    /** Geçici hata: mesaj yeniden denenmek üzere kuyruğa geri alındı. */
    case Retry;

    /** Kalıcı hata ya da deneme hakkı bitti: mesaj başarısız. */
    case Failed;

    /** Mesaj artık işlenecek durumda değil (başka işçi aldı, iptal edildi ...). */
    case Skipped;
}
