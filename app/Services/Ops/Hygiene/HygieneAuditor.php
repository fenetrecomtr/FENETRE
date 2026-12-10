<?php

namespace App\Services\Ops\Hygiene;

use App\Services\Ops\Deploy\PackageBuilder;
use Symfony\Component\Finder\Finder;

/**
 * Proje klasörü ve üretilmiş paket için mekanik hijyen denetimi (`project:hygiene`). Kurallar `config/ops.php`
 * `hygiene` bölümünden okunur; `tests/Architecture` aynı yapılandırmayı sınar, bu sınıf ise dağıtım betiğinin ve
 * `composer ci`'nin çağırabildiği komut satırı karşılığıdır. Hiçbir dosya değiştirilmez.
 */
final class HygieneAuditor
{
    /** Pakette bulunması ZORUNLU yollar. */
    private const REQUIRED_IN_PACKAGE = ['vendor/autoload.php', 'public/build/manifest.json', 'public/index.php', 'bootstrap/app.php', '.release-manifest.json', '.env.example', 'artisan'];

    /** Kaynak ağacında taranmayan dizinler. */
    private const SKIPPED_DIRECTORIES = ['vendor', 'node_modules', 'storage', 'bootstrap/cache', '.git', 'dist', '.claude'];

    public function __construct(private readonly PackageBuilder $builder) {}

    /**
     * Kaynak ağacı kuralları.
     *
     * @return list<HygieneFinding>
     */
    public function auditSource(string $root): array
    {
        $root = rtrim($root, '/');

        return [
            ...$this->strayMarkdown($root),
            ...$this->forbiddenDirectories($root),
            ...$this->gitignoreContract($root),
            ...$this->exportIgnoreContract($root),
            ...$this->deadFiles($root),
            ...$this->unknownRootEntries($root),
            ...$this->envExample($root),
            ...$this->envFileMode($root),
        ];
    }

    /**
     * Üretilmiş paket (`.tar.gz`) kuralları: yasak yol bulunamaz, zorunlu yol eksik olamaz.
     *
     * @return list<HygieneFinding>
     */
    public function auditPackage(string $archive): array
    {
        $paths = $this->builder->listArchive($archive);
        $findings = array_map(fn (string $path): HygieneFinding => new HygieneFinding('package_forbidden', $path), $this->builder->audit($paths));

        foreach (self::REQUIRED_IN_PACKAGE as $required) {
            if (! in_array($required, $paths, true)) {
                $findings[] = new HygieneFinding('package_missing', $required);
            }
        }

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            if (! array_any($paths, fn (string $path): bool => str_starts_with($path, 'lang/'.$locale.'/'))) {
                $findings[] = new HygieneFinding('package_missing', 'lang/'.$locale);
            }
        }

        return $findings;
    }

    /** @return list<HygieneFinding> */
    private function strayMarkdown(string $root): array
    {
        $allowed = (array) config('ops.hygiene.allowed_markdown');

        return $this->filesMatching($root, fn (string $path): bool => str_ends_with($path, '.md') && ! in_array($path, $allowed, true), 'stray_markdown');
    }

    /** @return list<HygieneFinding> */
    private function forbiddenDirectories(string $root): array
    {
        $findings = [];

        foreach ((array) config('ops.hygiene.forbidden_directories') as $directory) {
            if (is_dir($root.'/'.$directory)) {
                $findings[] = new HygieneFinding('forbidden_directory', (string) $directory);
            }
        }

        return $findings;
    }

    /** @return list<HygieneFinding> */
    private function gitignoreContract(string $root): array
    {
        $contents = is_file($root.'/.gitignore') ? (string) file_get_contents($root.'/.gitignore') : '';
        // Baştaki `/` (kökten bağlama) ve sondaki `/` (dizin) karşılaştırmada önemsizdir: `auth.json` ile `/auth.json` aynı sözleşmeyi karşılar.
        $lines = array_map(fn (string $line): string => trim(trim($line), '/'), explode("\n", $contents));

        return array_values(array_map(
            fn (string $path): HygieneFinding => new HygieneFinding('gitignore_missing', $path),
            array_filter((array) config('ops.hygiene.gitignore_required'), fn (string $path): bool => ! in_array(trim($path, '/'), $lines, true)),
        ));
    }

    /**
     * `.gitattributes` export-ignore listesi ile yapılandırma listesi iki yönde de aynı olmalıdır.
     *
     * @return list<HygieneFinding>
     */
    private function exportIgnoreContract(string $root): array
    {
        $contents = is_file($root.'/.gitattributes') ? (string) file_get_contents($root.'/.gitattributes') : '';
        preg_match_all('#^/?(\S+) export-ignore$#m', $contents, $matches);
        $actual = array_map(fn (string $path): string => ltrim($path, '/'), $matches[1]);
        $configured = (array) config('ops.hygiene.export_ignore');

        return [
            ...array_map(fn (string $path): HygieneFinding => new HygieneFinding('export_ignore_missing', $path), array_values(array_diff($configured, $actual))),
            ...array_map(fn (string $path): HygieneFinding => new HygieneFinding('export_ignore_extra', $path), array_values(array_diff($actual, $configured))),
        ];
    }

    /** @return list<HygieneFinding> */
    private function deadFiles(string $root): array
    {
        return $this->filesMatching($root, fn (string $path): bool => preg_match('/(\.(bak|orig|rej|swp|swo)|~)$|(^|\/)Thumbs\.db$/', $path) === 1, 'dead_file');
    }

    /**
     * Proje kökünde yalnız bilinen girdiler bulunabilir: pakete giren çalışma zamanı girdileri (`package_roots`) ile
     * yapılandırmada adı geçen geliştirme/dışlama girdileri. Listede olmayan (ör. yanlışlıkla bırakılmış çöp) dosya
     * ya da dizin bulgu olur; yeni meşru bir girdi önce yapılandırmaya eklenir.
     *
     * @return list<HygieneFinding>
     */
    private function unknownRootEntries(string $root): array
    {
        $known = [
            ...(array) config('ops.deploy.package_roots'),
            ...(array) config('ops.hygiene.export_ignore'),
            ...(array) config('ops.deploy.package_exclude'),
        ];
        $findings = [];

        foreach (scandir($root) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $this->isKnownRootEntry($entry, $known)) {
                continue;
            }

            $findings[] = new HygieneFinding('unknown_root_entry', $entry);
        }

        return $findings;
    }

    /** @param  list<string>  $known */
    private function isKnownRootEntry(string $entry, array $known): bool
    {
        return array_any($known, fn (string $pattern): bool => str_contains($pattern, '*')
            ? ! str_contains($pattern, '/') && fnmatch($pattern, $entry)
            : explode('/', $pattern)[0] === $entry);
    }

    /**
     * `.env.example` sır taşımamalı: parola/anahtar/belirteç değerleri boş olmalıdır.
     *
     * @return list<HygieneFinding>
     */
    private function envExample(string $root): array
    {
        $file = $root.'/.env.example';

        if (! is_file($file)) {
            return [new HygieneFinding('env_example_missing', '.env.example')];
        }

        $findings = [];

        foreach (explode("\n", (string) file_get_contents($file)) as $line) {
            if (preg_match('/^(APP_KEY|[A-Z0-9_]*(PASSWORD|SECRET|TOKEN|PRIVATE_KEY|API_KEY)[A-Z0-9_]*)=(.+)$/', trim($line), $match) === 1 && ! in_array(strtolower(trim($match[3], "\"' ")), ['', 'null'], true)) {
                $findings[] = new HygieneFinding('env_example_secret', $match[1]);
            }
        }

        return $findings;
    }

    /**
     * `.env` dosyası (varsa) en çok 0640 olabilir.
     *
     * @return list<HygieneFinding>
     */
    private function envFileMode(string $root): array
    {
        $file = $root.'/.env';

        if (is_file($file) && ((fileperms($file) & 0o777) & ~(int) config('ops.deploy.env_file_max_mode')) !== 0) {
            return [new HygieneFinding('env_file_mode', '.env')];
        }

        return [];
    }

    /**
     * Kaynak ağacındaki dosyaları (taranmayan dizinler hariç) koşula göre bulgulara çevirir.
     *
     * @param  callable(string): bool  $matches
     * @return list<HygieneFinding>
     */
    private function filesMatching(string $root, callable $matches, string $rule): array
    {
        $finder = Finder::create()->files()->in($root)->ignoreDotFiles(false)->ignoreVCS(true)
            ->exclude(self::SKIPPED_DIRECTORIES)
            ->filter(fn (\SplFileInfo $file): bool => $matches(str_replace($root.'/', '', $file->getPathname())));

        $findings = [];

        foreach ($finder as $file) {
            $findings[] = new HygieneFinding($rule, str_replace($root.'/', '', $file->getPathname()));
        }

        return $findings;
    }
}
