<?php

namespace App\Support\Seo\Geo\Validation;

use Carbon\CarbonImmutable;
use Throwable;

/** security.txt alanları için RFC 9116 denetimi: Contact ve Expires zorunludur; Expires gelecekte ve en çok 1 yıl ileride olmalıdır. */
final class SecurityTxtValidator
{
    /** @param  list<string>  $contacts */
    public function validate(array $contacts, ?string $expires): TextFileValidation
    {
        $errors = [];
        $warnings = [];

        $filled = array_filter($contacts, fn (string $contact): bool => trim($contact) !== '');

        if ($filled === []) {
            $errors[] = __('seo.validation.security.contact_required');
        } elseif (array_filter($filled, fn (string $contact): bool => ! SecurityContactRule::isValid($contact)) !== []) {
            $errors[] = __('seo.validation.security.contact_invalid');
        }

        if (blank($expires)) {
            $errors[] = __('seo.validation.security.expires_required');

            return new TextFileValidation($errors, $warnings);
        }

        try {
            $date = CarbonImmutable::parse($expires);
        } catch (Throwable) {
            return new TextFileValidation([...$errors, __('seo.validation.security.expires_invalid')], $warnings);
        }

        if ($date->isPast()) {
            $errors[] = __('seo.validation.security.expires_past');
        } elseif ($date->greaterThan(now()->addYear())) {
            $errors[] = __('seo.validation.security.expires_too_far');
        } elseif ($date->lessThan(now()->addDays(30))) {
            $warnings[] = __('seo.validation.security.expires_soon');
        }

        return new TextFileValidation($errors, $warnings);
    }
}
