<?php

namespace App\Support\DesignSystem\Catalog;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Bileşenlerin ürün görünümlerindeki kullanımı. Kök, `resources/views` altındaki görünümlerdir (katalog sayfaları ve bileşenlerin
 * kendisi hariç); bir ürün görünümünün kullandığı bileşenin içinde çağırdığı bileşenler de kullanılmış sayılır. Sayı, bileşeni
 * anan farklı dosya adedidir. Durum raporu (`reserve` ama kullanılan, `stable` ama kullanılmayan) buradan çıkar.
 */
final class ComponentUsage
{
    /** Ürün sayılmayan görünüm klasörleri: bileşen tanımları ve katalog. */
    private const NOT_PRODUCT = ['components/ui/', 'ds/styleguide/', 'ds/snippets/'];

    /** @var array<string, list<string>>|null Bileşen adı => onu anan görünümler. */
    private ?array $references = null;

    public function __construct(private readonly ?string $viewsPath = null) {}

    /** @return list<string> Bileşeni anan görünümler (görünüm köküne göre yol). */
    public function files(string $component): array
    {
        return $this->references()[$component] ?? [];
    }

    public function count(string $component): int
    {
        return count($this->files($component));
    }

    /** @return array<string, list<string>> */
    private function references(): array
    {
        if ($this->references !== null) {
            return $this->references;
        }

        $root = $this->viewsPath ?? resource_path('views');
        $queue = [];
        $signature = [];

        foreach (File::allFiles($root) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());

            if (! str_ends_with($relative, '.blade.php')) {
                continue;
            }

            $signature[] = $relative.$file->getMTime().$file->getSize();

            if (! $this->isCatalog($relative)) {
                $queue[$relative] = $file;
            }
        }

        // Tüm görünümleri her istekte okumak yerine, dosya değişim imzasına bağlı önbellek (bir dosya değişince tarama yenilenir).
        return $this->references = Cache::remember('ds.usage.'.md5($root.implode('|', $signature)), 3600, fn (): array => $this->scan($root, $queue));
    }

    /**
     * @param  array<string, SplFileInfo>  $queue  Taranacak ürün görünümleri
     * @return array<string, list<string>>
     */
    private function scan(string $root, array $queue): array
    {
        $references = [];
        $visited = [];

        while ($queue !== []) {
            $relative = (string) array_key_first($queue);
            $file = $queue[$relative];
            unset($queue[$relative]);
            $visited[$relative] = true;

            foreach ($this->tags($file) as $component) {
                $references[$component][$relative] = true;

                foreach ($this->definitionFiles($root, $component) as $path => $definition) {
                    if (! isset($visited[$path])) {
                        $queue[$path] = $definition;
                    }
                }
            }
        }

        return array_map(function (array $files): array {
            $names = array_keys($files);
            sort($names);

            return $names;
        }, $references);
    }

    private function isCatalog(string $relative): bool
    {
        foreach (self::NOT_PRODUCT as $folder) {
            if (str_starts_with($relative, $folder)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> Dosyada etiket olarak geçen bileşenler (yorum satırları sayılmaz). */
    private function tags(SplFileInfo $file): array
    {
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents()) ?? '';

        preg_match_all('/<(x-ui\.[a-z0-9.-]*[a-z0-9])(?=[\s\/>])/', $source, $matches);

        return array_values(array_unique($matches[1]));
    }

    /** @return array<string, SplFileInfo> Bileşenin görünüm dosyası (varsa). */
    private function definitionFiles(string $root, string $component): array
    {
        $base = 'components/'.str_replace('.', '/', substr($component, 2));

        foreach ([$base.'.blade.php', $base.'/index.blade.php'] as $relative) {
            if (is_file($root.'/'.$relative)) {
                return [$relative => new SplFileInfo($root.'/'.$relative, dirname($relative), $relative)];
            }
        }

        return [];
    }
}
