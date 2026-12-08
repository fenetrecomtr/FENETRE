<?php

namespace App\Enums\Comms;

/**
 * Bildirim kategorisi: abonelik ve bastırma kurallarını belirler.
 * Güvenlik, hesap ve faturalama zorunlu (işlemsel) iletilerdir; ürün ve pazarlama alıcı tarafından kapatılabilir.
 */
enum NotificationCategory: string
{
    case Security = 'security';
    case Account = 'account';
    case Billing = 'billing';
    case Product = 'product';
    case Marketing = 'marketing';

    /** Yöneticilere giden operasyon uyarıları (izleme, sistem, destek kuyruğu); alıcı kuralları bildirim matrisinden gelir. */
    case Operations = 'operations';

    /** Alıcı (müşteri/kişi) bu kategoriden abonelikten çıkabilir mi? */
    public function isUnsubscribable(): bool
    {
        return in_array($this, [self::Product, self::Marketing], true);
    }

    /** İşlemsel mi: yalnızca teslim edilemezlik (sert bounce, şikayet, geçersiz adres) bastırması engeller. */
    public function isTransactional(): bool
    {
        return ! $this->isUnsubscribable();
    }

    /** Alıcı açıkça onay vermeden gönderilemez mi (pazarlama: çift onay)? */
    public function requiresOptIn(): bool
    {
        return $this === self::Marketing;
    }

    public function label(): string
    {
        return __('comms.categories.'.$this->value);
    }
}
