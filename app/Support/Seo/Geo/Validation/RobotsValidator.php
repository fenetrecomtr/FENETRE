<?php

namespace App\Support\Seo\Geo\Validation;

/** robots.txt için basit sözdizimi denetimi; yalnızca uyarı üretir. */
final class RobotsValidator
{
    private const KNOWN_DIRECTIVES = ['user-agent', 'allow', 'disallow', 'sitemap', 'crawl-delay', 'host', 'clean-param'];

    public function validate(string $content): TextFileValidation
    {
        $warnings = [];
        $disallowAll = false;
        $allowRule = false;
        $hasUserAgent = false;

        foreach (preg_split('/\R/', $content) ?: [] as $number => $raw) {
            $line = trim(explode('#', $raw, 2)[0]);

            if ($line === '') {
                continue;
            }

            if (! str_contains($line, ':')) {
                $warnings[] = __('seo.validation.robots.no_colon', ['line' => $number + 1]);

                continue;
            }

            [$directive, $value] = array_map('trim', explode(':', $line, 2));
            $directive = strtolower($directive);

            if (! in_array($directive, self::KNOWN_DIRECTIVES, true)) {
                $warnings[] = __('seo.validation.robots.unknown_directive', ['line' => $number + 1, 'directive' => $directive]);

                continue;
            }

            if ($directive === 'user-agent') {
                $hasUserAgent = true;
            }

            if ($directive === 'sitemap' && ! preg_match('#^https?://#i', $value)) {
                $warnings[] = __('seo.validation.robots.sitemap_absolute', ['line' => $number + 1]);
            }

            $disallowAll = $disallowAll || ($directive === 'disallow' && $value === '/');
            $allowRule = $allowRule || ($directive === 'allow' && $value !== '');
        }

        if ($content !== '' && ! $hasUserAgent) {
            $warnings[] = __('seo.validation.robots.no_user_agent');
        }

        if ($disallowAll && $allowRule) {
            $warnings[] = __('seo.validation.robots.disallow_all_conflict');
        }

        return new TextFileValidation(warnings: $warnings);
    }
}
