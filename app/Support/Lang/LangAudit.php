<?php

namespace App\Support\Lang;

/**
 * Dil dosyalarının tutarlılık denetimi. Tek kaynak dil (config locales.source) referans alınır:
 * eksik/fazla dosya ve anahtar, boş değer, yer tutucu uyumsuzluğu, tanımsız anahtar kullanımı.
 * Denetim yalnızca dosya değerlerini inceler; panel düzenlemeleri (translation_overrides) dahil değildir.
 */
final class LangAudit
{
    public const MISSING_FILE = 'missing_file';

    public const EXTRA_FILE = 'extra_file';

    public const MISSING_KEY = 'missing_key';

    public const EXTRA_KEY = 'extra_key';

    public const EMPTY_VALUE = 'empty_value';

    public const PLACEHOLDER_MISMATCH = 'placeholder_mismatch';

    public const UNKNOWN_KEY = 'unknown_key';

    public const LOCALE_DIRECTORY = 'locale_directory';

    public function __construct(
        private readonly LangFiles $files,
        private readonly KeyUsageScanner $scanner,
    ) {}

    /**
     * @return list<array{type: string, locale: string, group: string, key: string, detail: string}>
     */
    public function run(bool $scanUsages = true): array
    {
        $issues = [...$this->checkLocaleDirectories(), ...$this->checkLocales()];

        if ($scanUsages) {
            $issues = [...$issues, ...$this->checkUsages()];
        }

        return $issues;
    }

    /** @return list<array{type: string, locale: string, group: string, key: string, detail: string}> */
    private function checkLocaleDirectories(): array
    {
        $issues = [];
        $directories = $this->files->localeDirectories();

        foreach (Locales::codes() as $locale) {
            if (! in_array($locale, $directories, true)) {
                $issues[] = $this->issue(self::LOCALE_DIRECTORY, $locale, detail: 'Dil klasörü yok');
            }
        }

        foreach (array_diff($directories, Locales::codes()) as $directory) {
            $issues[] = $this->issue(self::LOCALE_DIRECTORY, $directory, detail: 'Klasör config/locales.php içinde tanımlı değil');
        }

        return $issues;
    }

    /** @return list<array{type: string, locale: string, group: string, key: string, detail: string}> */
    private function checkLocales(): array
    {
        $source = Locales::source();
        $sourceGroups = $this->files->groups($source);
        $issues = [];

        foreach ($sourceGroups as $group) {
            foreach ($this->files->flat($source, $group) as $key => $value) {
                if (trim($value) === '') {
                    $issues[] = $this->issue(self::EMPTY_VALUE, $source, $group, $key);
                }
            }
        }

        foreach (Locales::translated() as $locale) {
            $groups = $this->files->groups($locale);

            foreach (array_diff($sourceGroups, $groups) as $group) {
                $issues[] = $this->issue(self::MISSING_FILE, $locale, $group);
            }

            foreach (array_diff($groups, $sourceGroups) as $group) {
                $issues[] = $this->issue(self::EXTRA_FILE, $locale, $group, detail: 'Kaynak dilde karşılığı yok');
            }

            foreach (array_intersect($sourceGroups, $groups) as $group) {
                array_push($issues, ...$this->compareGroup($locale, $group));
            }
        }

        return $issues;
    }

    /** @return list<array{type: string, locale: string, group: string, key: string, detail: string}> */
    private function compareGroup(string $locale, string $group): array
    {
        $reference = $this->files->flat(Locales::source(), $group);
        $translated = $this->files->flat($locale, $group);
        $issues = [];

        foreach (array_diff_key($reference, $translated) as $key => $value) {
            $issues[] = $this->issue(self::MISSING_KEY, $locale, $group, $key);
        }

        foreach (array_diff_key($translated, $reference) as $key => $value) {
            $issues[] = $this->issue(self::EXTRA_KEY, $locale, $group, $key);
        }

        foreach (array_intersect_key($translated, $reference) as $key => $value) {
            if (trim($value) === '') {
                $issues[] = $this->issue(self::EMPTY_VALUE, $locale, $group, $key);

                continue;
            }

            $result = PlaceholderValidator::compare($reference[$key], $value);

            if ($result['missing'] !== [] || $result['unexpected'] !== []) {
                $issues[] = $this->issue(self::PLACEHOLDER_MISMATCH, $locale, $group, $key, $this->describePlaceholders($result));
            }
        }

        return $issues;
    }

    /** @return list<array{type: string, locale: string, group: string, key: string, detail: string}> */
    private function checkUsages(): array
    {
        $source = Locales::source();
        $known = [];

        foreach ($this->files->groups($source) as $group) {
            foreach (array_keys($this->files->flat($source, $group)) as $key) {
                $known[$group.'.'.$key] = true;
            }
        }

        $issues = [];

        foreach ($this->scanner->scan() as $usage) {
            if (! $this->isDefined($usage['key'], $known)) {
                $issues[] = $this->issue(self::UNKNOWN_KEY, $source, detail: "{$usage['key']} ({$usage['file']}:{$usage['line']})", key: $usage['key']);
            }
        }

        return $issues;
    }

    /**
     * Anahtar doğrudan, bir dizi grubunun (örn. "settings.days") öneki ya da çalışma anında tamamlanan bir ad öneki
     * (örn. "ds_catalog.page.tokens_" + katman; `_` ile biter) olarak tanımlıysa true.
     *
     * @param  array<string, true>  $known
     */
    private function isDefined(string $key, array $known): bool
    {
        if (isset($known[$key])) {
            return true;
        }

        $prefix = str_ends_with($key, '_') ? $key : $key.'.';

        foreach (array_keys($known) as $candidate) {
            if (str_starts_with($candidate, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** @param  array{missing: list<string>, unexpected: list<string>}  $result */
    private function describePlaceholders(array $result): string
    {
        $parts = [];

        if ($result['missing'] !== []) {
            $parts[] = 'eksik: '.implode(' ', $result['missing']);
        }

        if ($result['unexpected'] !== []) {
            $parts[] = 'fazla: '.implode(' ', $result['unexpected']);
        }

        return implode('; ', $parts);
    }

    /** @return array{type: string, locale: string, group: string, key: string, detail: string} */
    private function issue(string $type, string $locale, string $group = '', string $key = '', string $detail = ''): array
    {
        return compact('type', 'locale', 'group', 'key', 'detail');
    }
}
