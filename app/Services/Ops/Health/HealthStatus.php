<?php

namespace App\Services\Ops\Health;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Bir sağlık denetiminin sonucu. `unknown` "denetlenemedi / bu ortamda geçerli değil" demektir ve genel durumu
 * kötüleştirmez (örneğin Meilisearch kullanılmayan kurulumda); yalnız `warning` ve `critical` kötüleştirir.
 */
enum HealthStatus: string implements HasColor, HasIcon, HasLabel
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Critical = 'critical';
    case Unknown = 'unknown';

    public function getLabel(): string
    {
        return __('ops_panel.health.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Ok => 'success',
            self::Warning => 'warning',
            self::Critical => 'danger',
            self::Unknown => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Ok => Heroicon::OutlinedCheckCircle,
            self::Warning => Heroicon::OutlinedExclamationTriangle,
            self::Critical => Heroicon::OutlinedXCircle,
            self::Unknown => Heroicon::OutlinedQuestionMarkCircle,
        };
    }

    /** Durum noktasının arka plan sınıfı (renk tek başına anlam taşımaz; yanında ikon ve metin vardır). */
    public function dotClass(): string
    {
        return match ($this) {
            self::Ok => 'bg-success-500',
            self::Warning => 'bg-warning-500',
            self::Critical => 'bg-danger-500',
            self::Unknown => 'bg-gray-400',
        };
    }

    /** Kötülük sırası: yüksek sayı daha kötü. `unknown` ve `ok` genel durumu etkilemez. */
    public function severity(): int
    {
        return match ($this) {
            self::Critical => 2,
            self::Warning => 1,
            self::Ok, self::Unknown => 0,
        };
    }

    /** Bildirim gerektiren (uyarı veya kritik) durum mu? */
    public function isDegraded(): bool
    {
        return $this->severity() > 0;
    }
}
