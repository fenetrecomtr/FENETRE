<?php

namespace App\Support\Seo\Geo\Validation;

/** ads.txt / app-ads.txt satır denetimi: "alan, yayıncı_kimliği, DIRECT|RESELLER[, sertifika_kimliği]". Hatalar kaydı engeller. */
final class AdsTxtValidator
{
    private const VARIABLES = ['contact', 'subdomain', 'inventorypartnerdomain', 'ownerdomain', 'managerdomain'];

    public function validate(string $content): TextFileValidation
    {
        $errors = [];

        foreach (preg_split('/\R/', $content) ?: [] as $number => $raw) {
            $line = trim(explode('#', $raw, 2)[0]);

            if ($line === '') {
                continue;
            }

            if (preg_match('/^([A-Za-z]+)\s*=\s*\S+/', $line, $variable) === 1) {
                if (! in_array(strtolower($variable[1]), self::VARIABLES, true)) {
                    $errors[] = __('seo.validation.ads.unknown_variable', ['line' => $number + 1]);
                }

                continue;
            }

            $fields = array_map('trim', explode(',', $line));

            if (count($fields) < 3 || count($fields) > 4 || in_array('', $fields, true)) {
                $errors[] = __('seo.validation.ads.field_count', ['line' => $number + 1]);
            } elseif (! in_array(strtoupper($fields[2]), ['DIRECT', 'RESELLER'], true)) {
                $errors[] = __('seo.validation.ads.relationship', ['line' => $number + 1]);
            }
        }

        return new TextFileValidation($errors);
    }
}
