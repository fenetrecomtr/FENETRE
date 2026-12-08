<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\CheckOutcome;
use App\Models\License;
use App\Models\LicenseActivation;

/** Bir uç noktanın imzalanmamış cevabı ve istek günlüğü için gereken sonuç bilgisi. */
final readonly class Answer
{
    /** @param  array<string, mixed>  $payload  İmzalanacak yük (alan sırası sabit). */
    public function __construct(
        public array $payload,
        public CheckOutcome $outcome,
        public ?License $license = null,
        public ?LicenseActivation $activation = null,
    ) {}
}
