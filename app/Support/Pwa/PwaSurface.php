<?php

namespace App\Support\Pwa;

use App\Settings\PwaSettings;
use App\Support\Panel\PanelPath;

/**
 * PWA'nın yüzeyleri: yönetim paneli ve genel site. Kapsam, kimlik ve başlangıç adresi buradan türetilir;
 * panel yolu (`/admin` gibi) koda sabitlenmez, panel yapılandırmasından okunur.
 */
enum PwaSurface: string
{
    case Admin = 'admin';
    case Site = 'site';

    /** Kök-göreli panel yolu, başında eğik çizgi, sonunda yok (örn. panel yolu admin ise /admin). */
    public static function panelPath(): string
    {
        return PanelPath::relative();
    }

    /** Service worker kapsamı; yönetimde sondaki eğik çizgi bilerek yoktur (panel kök sayfası kapsama girer). */
    public function scope(): string
    {
        return match ($this) {
            self::Admin => self::panelPath(),
            self::Site => '/',
        };
    }

    /** Manifest kimliği: başlangıç adresi değişse bile uygulama kimliği sabit kalır. */
    public function id(): string
    {
        return $this->scope();
    }

    public function startUrl(): string
    {
        return $this->scope().'?source=pwa';
    }

    public function manifestRoute(): string
    {
        return 'pwa.'.$this->value.'.manifest';
    }

    public function serviceWorkerRoute(): string
    {
        return 'pwa.'.$this->value.'.sw';
    }

    public function isEnabled(PwaSettings $settings): bool
    {
        return match ($this) {
            self::Admin => $settings->admin_enabled,
            self::Site => $settings->site_enabled,
        };
    }
}
