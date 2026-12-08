<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * Talep durumu ve durum makinesi.
 *
 * `pending` SLA çözüm saatini durdurur, `on_hold` durdurmaz. `closed` ve `merged` kalıcıdır.
 */
enum TicketStatus: string implements HasColor, HasIcon, HasLabel
{
    case New = 'new';
    case Open = 'open';
    case Pending = 'pending';
    case OnHold = 'on_hold';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Merged = 'merged';

    /**
     * Bu durumdan geçilebilecek durumlar.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Open, self::Pending, self::OnHold, self::Resolved, self::Merged],
            self::Open => [self::Pending, self::OnHold, self::Resolved, self::Merged],
            self::Pending => [self::Open, self::OnHold, self::Resolved, self::Merged],
            self::OnHold => [self::Open, self::Pending, self::Resolved, self::Merged],
            self::Resolved => [self::Open, self::Closed],
            self::Closed, self::Merged => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Talep hâlâ üzerinde çalışılan bir durumda mı? */
    public function isOpenState(): bool
    {
        return in_array($this, self::openStates(), true);
    }

    /** Kalıcı (geri dönüşü olmayan) durum mu? */
    public function isTerminal(): bool
    {
        return $this === self::Closed || $this === self::Merged;
    }

    /** Bu durum SLA çözüm saatini durdurur mu? */
    public function pausesSla(): bool
    {
        return $this === self::Pending;
    }

    /** @return list<self> */
    public static function openStates(): array
    {
        return [self::New, self::Open, self::Pending, self::OnHold];
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return array_map(fn (self $status): string => $status->value, self::openStates());
    }

    public function getLabel(): string
    {
        return __('support.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Open => 'warning',
            self::Resolved => 'success',
            self::Pending, self::OnHold, self::Closed, self::Merged => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::New => 'heroicon-o-sparkles',
            self::Open => 'heroicon-o-inbox',
            self::Pending => 'heroicon-o-clock',
            self::OnHold => 'heroicon-o-pause-circle',
            self::Resolved => 'heroicon-o-check-circle',
            self::Closed => 'heroicon-o-lock-closed',
            self::Merged => 'heroicon-o-arrows-pointing-in',
        };
    }
}
