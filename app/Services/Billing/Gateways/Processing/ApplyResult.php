<?php

namespace App\Services\Billing\Gateways\Processing;

/** Sağlayıcı durumunun uygulanması sonucu: değişiklik yapıldı, değişmedi (yinelenen/eski olay) ya da inceleme gerekiyor. */
final readonly class ApplyResult
{
    public const APPLIED = 'applied';

    public const UNCHANGED = 'unchanged';

    public const REVIEW = 'review';

    private function __construct(public string $outcome, public ?string $reason = null) {}

    public static function applied(): self
    {
        return new self(self::APPLIED);
    }

    public static function unchanged(): self
    {
        return new self(self::UNCHANGED);
    }

    public static function review(string $reason): self
    {
        return new self(self::REVIEW, $reason);
    }

    public function needsReview(): bool
    {
        return $this->outcome === self::REVIEW;
    }
}
