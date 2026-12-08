<?php

namespace App\Services\Monitoring\Status\Subscriptions;

/** Durum sayfası aboneliğinin yaşam döngüsü. */
enum SubscriberStatus: string
{
    /** Adres kaydedildi, e-postadaki onay bağlantısı henüz açılmadı: bildirim GİTMEZ. */
    case Pending = 'pending';

    /** Çift onay tamamlandı: bildirimler gider. */
    case Confirmed = 'confirmed';

    /** Abone çıktı: bildirim gitmez; yeniden abonelik yeni onay ister. */
    case Unsubscribed = 'unsubscribed';
}
