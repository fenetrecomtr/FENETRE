<?php

namespace App\Support\Seo\Geo\Validation;

/** llms.txt biçim denetimi (llmstxt.org): tek H1, blockquote özet, bağlantı biçimi. Yalnızca uyarı üretir. */
final class LlmsValidator
{
    public function validate(string $content): TextFileValidation
    {
        $warnings = [];
        $lines = preg_split('/\R/', $content) ?: [];

        $h1Count = count(array_filter($lines, fn (string $line): bool => (bool) preg_match('/^# \S/', $line)));

        if ($h1Count !== 1) {
            $warnings[] = __('seo.validation.llms.single_h1');
        }

        if (! array_filter($lines, fn (string $line): bool => str_starts_with($line, '> '))) {
            $warnings[] = __('seo.validation.llms.blockquote');
        }

        foreach ($lines as $number => $line) {
            if (str_starts_with($line, '- ') && str_contains($line, '](') === false && str_contains($line, '[')) {
                $warnings[] = __('seo.validation.llms.link_format', ['line' => $number + 1]);
            }
        }

        return new TextFileValidation(warnings: $warnings);
    }
}
