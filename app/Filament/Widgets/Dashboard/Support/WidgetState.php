<?php

namespace App\Filament\Widgets\Dashboard\Support;

use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricState;

/**
 * Bir ölçümün ekranda nasıl anlatılacağı. `MetricState` verinin KAYNAKTAKİ durumudur (yok/değer/boş); bu enum buna
 * "bayat" bilgisini ekler: değer var ama yenilenememiş (önbellekteki hesap zamanı eşikten eski).
 */
enum WidgetState: string
{
    /** Değer güncel. */
    case Ready = 'ready';

    /** Değer var ama eşikten eski; gösterilir ve uyarıyla işaretlenir. */
    case Stale = 'stale';

    /** Kaynak var, gösterilecek kayıt yok. */
    case Empty = 'empty';

    /** Kaynak okunamadı ya da henüz yok. */
    case Error = 'error';

    /** Bir değerin "bayat" sayılması için hesaplanma zamanının en çok yaşı (saniye). */
    public const STALE_AFTER_SECONDS = 900;

    /** @param  MetricResult<mixed>  $result */
    public static function of(MetricResult $result): self
    {
        return match ($result->state) {
            MetricState::Unavailable => self::Error,
            MetricState::Empty => self::Empty,
            MetricState::Value => $result->asOf->lessThan(now()->subSeconds(self::STALE_AFTER_SECONDS)) ? self::Stale : self::Ready,
        };
    }

    /** Değer gösterilebilir mi? (Güncel ya da bayat.) */
    public function hasValue(): bool
    {
        return $this === self::Ready || $this === self::Stale;
    }
}
