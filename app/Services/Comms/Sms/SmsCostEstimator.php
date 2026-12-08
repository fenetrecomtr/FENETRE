<?php

namespace App\Services\Comms\Sms;

use App\Services\Comms\Transport\SmsSegments;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * SMS maliyet tahmini: parça sayısı x birim fiyat. Birim fiyat ülke çağrı koduna göre `comms.sms.unit_prices`
 * (`['90' => '0.4500', '*' => '1.2000']`) tablosundan gelir; para hesabı `brick/math` ile yapılır (float yok).
 */
class SmsCostEstimator
{
    public function __construct(private readonly PhoneNormalizer $phones) {}

    /** @return array{encoding: string, segments: int, length: int, unit_price: string, total: string} */
    public function estimate(string $text, ?string $e164 = null): array
    {
        $analysis = SmsSegments::analyze($text);
        $unit = BigDecimal::of($this->unitPrice($e164));

        return [
            ...$analysis,
            'unit_price' => (string) $unit->toScale(4, RoundingMode::HalfUp),
            'total' => (string) $unit->multipliedBy($analysis['segments'])->toScale(4, RoundingMode::HalfUp),
        ];
    }

    private function unitPrice(?string $e164): string
    {
        $prices = (array) config('comms.sms.unit_prices', []);
        $code = $e164 !== null ? $this->phones->countryCode($e164) : null;

        return (string) ($prices[(string) $code] ?? $prices['*'] ?? '0');
    }
}
