<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\CheckOutcome;
use Illuminate\Http\Request;

/**
 * Denetleyicinin istek niteliğine bıraktığı sonuç özeti; `LogLicenseCall` ara katmanı bunu istek günlüğüne yazar.
 * Hata cevaplarında (doğrulama, oran sınırı vb.) bu özet bulunmaz, sonuç hata istisnasından türetilir.
 */
final readonly class CallRecord
{
    public const ATTRIBUTE = 'license.call';

    public function __construct(
        public CheckOutcome $outcome,
        public ?int $licenseId = null,
        public ?int $activationId = null,
        public ?int $releaseId = null,
    ) {}

    public static function fromAnswer(Answer $answer): self
    {
        return new self($answer->outcome, $answer->license?->getKey(), $answer->activation?->getKey());
    }

    public static function of(Request $request): ?self
    {
        $record = $request->attributes->get(self::ATTRIBUTE);

        return $record instanceof self ? $record : null;
    }

    public function bindTo(Request $request): void
    {
        $request->attributes->set(self::ATTRIBUTE, $this);
    }
}
