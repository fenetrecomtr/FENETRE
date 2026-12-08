<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Bir izleyicinin görünen durumu. İlk beşi özet şeridinde sayılır; `pending`, `paused` ve `maintenance`
 * yardımcı durumlardır. Görünen durum önceliği `StateResolver` içinde belirlenir.
 */
enum HealthState: string implements HasColor, HasIcon, HasLabel
{
    case Up = 'up';
    case Degraded = 'degraded';
    case Down = 'down';
    case Stale = 'stale';
    case Flapping = 'flapping';
    case Pending = 'pending';
    case Paused = 'paused';
    case Maintenance = 'maintenance';

    public function getLabel(): string
    {
        return __('monitoring.states.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Up => 'success',
            self::Degraded => 'warning',
            self::Down => 'danger',
            self::Flapping => 'info',
            self::Maintenance => 'primary',
            self::Stale, self::Pending, self::Paused => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Up => Heroicon::OutlinedCheckCircle,
            self::Degraded => Heroicon::OutlinedExclamationTriangle,
            self::Down => Heroicon::OutlinedXCircle,
            self::Stale => Heroicon::OutlinedClock,
            self::Flapping => Heroicon::OutlinedArrowsUpDown,
            self::Pending => Heroicon::OutlinedQuestionMarkCircle,
            self::Paused => Heroicon::OutlinedPauseCircle,
            self::Maintenance => Heroicon::OutlinedWrenchScrewdriver,
        };
    }

    /** Kötülük sırası: yüksek değer daha kötü; yardımcı durumlar 0'dır. */
    public function severityRank(): int
    {
        return match ($this) {
            self::Down => 5,
            self::Flapping => 4,
            self::Stale => 3,
            self::Degraded => 2,
            self::Up => 1,
            self::Pending, self::Paused, self::Maintenance => 0,
        };
    }

    /** Olay açmayı gerektiren (sağlıksız) durum mu? */
    public function isUnhealthy(): bool
    {
        return match ($this) {
            self::Degraded, self::Down, self::Stale, self::Flapping => true,
            default => false,
        };
    }

    /** Özet şeridinde kendi sayacı olan durum mu? */
    public function countsInStrip(): bool
    {
        return match ($this) {
            self::Up, self::Degraded, self::Down, self::Stale, self::Flapping => true,
            default => false,
        };
    }

    /** Altta yatan sağlık (`health` sütunu) olarak geçerli mi? */
    public function isHealth(): bool
    {
        return match ($this) {
            self::Up, self::Degraded, self::Down => true,
            default => false,
        };
    }

    /** Durum noktasının Tailwind arka plan sınıfı. */
    public function dotClass(): string
    {
        return match ($this) {
            self::Up => 'bg-success-500',
            self::Degraded => 'bg-warning-500',
            self::Down => 'bg-danger-500',
            self::Flapping => 'bg-info-500',
            self::Maintenance => 'bg-primary-500',
            self::Stale, self::Pending, self::Paused => 'bg-gray-400',
        };
    }
}
