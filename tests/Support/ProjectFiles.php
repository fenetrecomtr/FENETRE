<?php

namespace Tests\Support;

use Symfony\Component\Finder\Finder;

/**
 * Mimari ve hijyen testleri için proje dosyası tarayıcısı.
 *
 * Bağımlılık, derleme çıktısı, çalışma zamanı ve yapay zekâ yapılandırma dizinleri her taramadan dışlanır;
 * böylece testler yalnızca bu projenin kendi yazdığı dosyalara bakar.
 */
final class ProjectFiles
{
    /** Taramadan her zaman dışlanan dizin adları (yol bileşeni olarak). */
    private const EXCLUDED_DIRECTORIES = ['vendor', 'node_modules', '.git', '.claude', '.idea', '.vscode', 'build', 'cache'];

    /**
     * Verilen kök dizinlerdeki (proje köküne göre) dosyaları döndürür.
     *
     * @param  list<string>  $roots  Proje köküne göre dizin yolları (örn. `app`, `resources/views`)
     * @param  list<string>  $extensions  Dosya uzantıları; boşsa hepsi
     * @return list<string> Proje köküne göre göreli yollar (sıralı)
     */
    public static function in(array $roots, array $extensions = []): array
    {
        $existing = array_values(array_filter(
            array_map(fn (string $root): string => base_path($root), $roots),
            is_dir(...),
        ));

        if ($existing === []) {
            return [];
        }

        $finder = Finder::create()->files()->ignoreDotFiles(false)->in($existing)->exclude(self::EXCLUDED_DIRECTORIES);

        foreach ($extensions as $extension) {
            $finder->name('*.'.$extension);
        }

        $paths = [];

        foreach ($finder as $file) {
            $paths[] = ltrim(substr($file->getPathname(), strlen(base_path())), '/');
        }

        sort($paths);

        return $paths;
    }

    /**
     * Proje kökündeki (alt dizinlere inmeden) dosyaları döndürür.
     *
     * @return list<string>
     */
    public static function rootFiles(): array
    {
        $paths = [];

        foreach (Finder::create()->files()->ignoreDotFiles(false)->in(base_path())->depth('== 0') as $file) {
            $paths[] = $file->getFilename();
        }

        sort($paths);

        return $paths;
    }

    /**
     * Uygulamanın kendi yazdığı kaynak dosyaları: uygulama kodu, yapılandırma, veritabanı, rotalar, kaynaklar,
     * dil dosyaları ve açılış dosyaları (test ve ortam dosyaları dışarıda).
     *
     * @param  list<string>  $extensions
     * @return list<string>
     */
    public static function sources(array $extensions = ['php', 'js', 'css']): array
    {
        return self::in(['app', 'config', 'database', 'routes', 'resources', 'lang', 'bootstrap'], $extensions);
    }

    /**
     * `.env.example` satırlarını anahtar => değer (tırnaksız) olarak okur.
     *
     * @return array<string, string>
     */
    public static function envExample(): array
    {
        $entries = [];

        foreach (explode("\n", self::read('.env.example')) as $line) {
            if (preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $line, $match)) {
                $entries[$match[1]] = trim($match[2], " \t\"'");
            }
        }

        return $entries;
    }

    /** Dosyanın içeriğini okur. */
    public static function read(string $relativePath): string
    {
        return (string) file_get_contents(base_path($relativePath));
    }

    /** Verilen yol, listedeki bir dizin veya dosya önekinin altında mı? */
    public static function under(string $relativePath, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            $prefix = rtrim($prefix, '/');

            if ($relativePath === $prefix || str_starts_with($relativePath, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
