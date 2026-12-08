<?php

namespace App\Enums\Cms;

/** Elle tanımlanan yönlendirmenin HTTP durumu (410 = kalıcı olarak kaldırıldı). */
enum RedirectStatus: int
{
    case MovedPermanently = 301;
    case Found = 302;
    case TemporaryRedirect = 307;
    case PermanentRedirect = 308;
    case Gone = 410;

    /** Hedef adres gerektirmeyen durum mu? */
    public function isGone(): bool
    {
        return $this === self::Gone;
    }

    public function label(): string
    {
        return __('cms.redirect_status.'.$this->value);
    }
}
