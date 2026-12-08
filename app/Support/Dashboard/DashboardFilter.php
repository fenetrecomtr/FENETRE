<?php

namespace App\Support\Dashboard;

use App\Enums\Currency;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Kontrol Paneli ölçümlerinin tarih aralığı ve para birimi süzgeci; aralık yarı açıktır `[from, to)`. */
final readonly class DashboardFilter
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?Currency $currency = null,
        public DashboardRangePreset $preset = DashboardRangePreset::Last30Days,
    ) {}

    /** Hazır seçenekten süzgeç kurar. */
    public static function forPreset(DashboardRangePreset $preset, ?Currency $currency = null, ?CarbonImmutable $now = null): self
    {
        [$from, $to] = $preset->resolve($now ?? CarbonImmutable::now(), (string) config('app.timezone'));

        return new self($from, $to, $currency, $preset);
    }

    /**
     * Özel aralık: iki uç da dahildir (kullanıcı "1-31 Ocak" seçer), iç gösterim yarı açıktır. Bitiş başlangıçtan önce
     * olamaz ve aralık `panel.dashboard.max_custom_range_days` gününü aşamaz.
     *
     * @throws InvalidArgumentException
     */
    public static function custom(CarbonImmutable $from, CarbonImmutable $to, ?Currency $currency = null): self
    {
        $timezone = (string) config('app.timezone');
        $start = $from->setTimezone($timezone)->startOfDay();
        $end = $to->setTimezone($timezone)->startOfDay()->addDay();

        if ($end->lessThanOrEqualTo($start)) {
            throw new InvalidArgumentException('Bitiş tarihi başlangıçtan önce olamaz.');
        }

        if ($start->diffInDays($end) > (int) config('panel.dashboard.max_custom_range_days', 730)) {
            throw new InvalidArgumentException('Özel tarih aralığı izin verilen en uzun süreyi aşıyor.');
        }

        return new self($start, $end, $currency, DashboardRangePreset::Custom);
    }

    /** Aynı uzunlukta, hemen önceki aralık (eğilim karşılaştırması için). */
    public function previousPeriod(): self
    {
        $seconds = $this->from->diffInSeconds($this->to);

        return new self($this->from->subSeconds($seconds), $this->from, $this->currency, $this->preset);
    }

    /** Önbellek anahtarı için kararlı özet. */
    public function hash(): string
    {
        return sha1($this->from->toIso8601String().'|'.$this->to->toIso8601String().'|'.($this->currency->value ?? 'all'));
    }
}
