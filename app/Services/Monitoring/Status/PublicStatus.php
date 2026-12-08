<?php

namespace App\Services\Monitoring\Status;

use App\Enums\Monitoring\HealthState;

/**
 * Halka açık sayfanın durum sözlüğü (Statuspage sözleşmesi). Dahili `HealthState` değerleri doğrudan
 * gösterilmez; yalnız bu sınırlı ve müşteri verisi taşımayan küme dışarı çıkar.
 */
enum PublicStatus: string
{
    case Operational = 'operational';
    case Degraded = 'degraded';
    case PartialOutage = 'partial_outage';
    case MajorOutage = 'major_outage';
    case Maintenance = 'maintenance';

    /** Bir bileşenin dahili durumunu halka açık karşılığına çevirir. */
    public static function fromHealth(HealthState $state): self
    {
        return match ($state) {
            HealthState::Down => self::MajorOutage,
            HealthState::Degraded, HealthState::Stale, HealthState::Flapping => self::Degraded,
            HealthState::Maintenance => self::Maintenance,
            HealthState::Up, HealthState::Pending, HealthState::Paused => self::Operational,
        };
    }

    /** Kötülük sırası: genel durum bileşenlerin en kötüsünden (kesinti bakımdan önce) türer. */
    public function severity(): int
    {
        return match ($this) {
            self::MajorOutage => 4,
            self::PartialOutage => 3,
            self::Degraded => 2,
            self::Maintenance => 1,
            self::Operational => 0,
        };
    }

    public function label(): string
    {
        return __('monitoring_status.status.'.$this->value);
    }

    /** Rozet çeşidi (tasarım sistemi `x-ui.badge`); renk tek başına anlatmaz, ikon ve metin her zaman birlikte gelir. */
    public function variant(): string
    {
        return match ($this) {
            self::Operational => 'success',
            self::Degraded, self::PartialOutage => 'warning',
            self::MajorOutage => 'destructive',
            self::Maintenance => 'info',
        };
    }

    /** Durumu renksiz de ayırt ettiren Heroicons adı. */
    public function icon(): string
    {
        return match ($this) {
            self::Operational => 'check-circle',
            self::Degraded => 'arrow-trending-down',
            self::PartialOutage => 'exclamation-triangle',
            self::MajorOutage => 'x-circle',
            self::Maintenance => 'wrench-screwdriver',
        };
    }

    /** Durum çubuğunun `data-state` değeri (tasarım sisteminin `data-*` nitelik sözleşmesi). */
    public function barState(): string
    {
        return str_replace('_', '-', $this->value);
    }
}
