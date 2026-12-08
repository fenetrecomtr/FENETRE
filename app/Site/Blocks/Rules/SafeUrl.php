<?php

namespace App\Site\Blocks\Rules;

use App\Site\Routing\SafeLink;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Bağlantı hedefi güvenliği: yalnız site içi yol (`/`, `#`), `http(s)`, `mailto` ve `tel`.
 * `javascript:`, `data:` gibi şemalar ve protokol-göreli (`//alan`) adresler reddedilir.
 */
final class SafeUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if (SafeLink::isAllowed($value)) {
            return;
        }

        $fail('cms.errors.unsafe_url')->translate();
    }
}
