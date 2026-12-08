<?php

namespace App\Services\Ops\Hygiene;

/** Hijyen denetiminin tek bulgusu: hangi kural, hangi yol/konu. Ayrıntı metni dil dosyasındaki `rules.{rule}` anahtarından gelir. */
final readonly class HygieneFinding
{
    public function __construct(public string $rule, public string $subject) {}

    public function message(): string
    {
        return (string) __('ops_deploy.hygiene.rules.'.$this->rule);
    }
}
