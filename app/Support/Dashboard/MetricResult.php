<?php

namespace App\Support\Dashboard;

use Carbon\CarbonImmutable;

/**
 * Bir ölçümün sonucu. `null` ile `0` karışmasın diye durum açıkça taşınır:
 * kaynak yoksa `Unavailable`, kaynak var ama kayıt yoksa `Empty`, değer varsa `Value` (sıfır dahil).
 *
 * @template-covariant T
 */
final readonly class MetricResult
{
    /** @param  T|null  $value */
    private function __construct(
        public MetricState $state,
        public mixed $value,
        public CarbonImmutable $asOf,
        public ?MetricTrend $trend = null,
    ) {}

    /** @return self<mixed> */
    public static function unavailable(): self
    {
        return new self(MetricState::Unavailable, null, CarbonImmutable::now());
    }

    /**
     * @template V
     *
     * @param  V  $value
     * @return self<V>
     */
    public static function value(mixed $value, ?MetricTrend $trend = null): self
    {
        return new self(MetricState::Value, $value, CarbonImmutable::now(), $trend);
    }

    /** @return self<mixed> */
    public static function empty(): self
    {
        return new self(MetricState::Empty, null, CarbonImmutable::now());
    }

    public function isUnavailable(): bool
    {
        return $this->state === MetricState::Unavailable;
    }

    public function isEmpty(): bool
    {
        return $this->state === MetricState::Empty;
    }

    /**
     * Aynı durum ve hesaplanma zamanıyla, değeri dönüştürülmüş bir kopya (örn. MRR'dan türetilen ARR: bayatlık ve
     * hata durumu kaynak sonuçtan aynen taşınır). Değer yoksa (hata/boş) dönüştürme uygulanmaz.
     *
     * @template V
     *
     * @param  callable(T): V  $transform
     * @return self<V>
     */
    public function map(callable $transform): self
    {
        return new self($this->state, $this->state === MetricState::Value ? $transform($this->value) : null, $this->asOf, $this->trend);
    }

    /** Değer varsa değeri, yoksa verilen yedeği döndürür. */
    public function valueOr(mixed $fallback): mixed
    {
        return $this->state === MetricState::Value ? $this->value : $fallback;
    }
}
