<?php

namespace App\Support\DesignSystem\Catalog;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use RuntimeException;

/**
 * Katalog örnekleri tek kaynaktan: stil rehberi sayfalarındaki `<x-ui.styleguide.specimen>` blokları okunur. Aynı kaynak hem
 * ekrandaki canlı örneği hem de "Kodu Göster" metnini üretir; bileşen sayfası bloğu sayfanın hazırlık bölümüyle (`@use`,
 * `@php`) birlikte yeniden derler.
 */
final class SpecimenLibrary
{
    private const BLOCK = '/^[ \t]*<x-ui\.styleguide\.specimen\s+id="([\w-]+)"(.*?)(?<![-=])>[ \t]*\n(.*?)^[ \t]*<\/x-ui\.styleguide\.specimen>[ \t]*$/ms';

    /** @var array<string, array<string, array{names: list<string>, attributes: string, body: string, block: string}>> */
    private array $pages = [];

    public function __construct(private readonly ?string $directory = null) {}

    /** @return array<string, array{names: list<string>, attributes: string, body: string, block: string}> Kimlik => örnek. */
    public function page(string $page): array
    {
        if (isset($this->pages[$page])) {
            return $this->pages[$page];
        }

        preg_match_all(self::BLOCK, $this->source($page), $matches, PREG_SET_ORDER);

        $specimens = [];

        foreach ($matches as [$block, $id, $attributes, $body]) {
            $names = [];

            if (preg_match('/:names="\[(.*?)\]"/s', $attributes, $list) === 1) {
                preg_match_all("/'([\w.-]+)'/", $list[1], $found);
                $names = $found[1];
            }

            $specimens[$id] = ['names' => $names, 'attributes' => $attributes, 'body' => $this->dedent($body), 'block' => $block];
        }

        return $this->pages[$page] = $specimens;
    }

    /** Ekranda gösterilen kaynak; örnek yoksa null. */
    public function code(string $page, string $id): ?string
    {
        return $this->page($page)[$id]['body'] ?? null;
    }

    /**
     * Verilen bileşenlerden birini gösteren örnekler.
     *
     * @param  list<string>  $components  `x-ui.` ön ekli adlar
     * @param  list<string>  $pages  Taranacak katalog sayfaları
     * @return list<array{page: string, id: string}>
     */
    public function showing(array $components, array $pages): array
    {
        $found = [];

        foreach ($pages as $page) {
            foreach ($this->page($page) as $id => $specimen) {
                if (array_intersect(array_map(fn (string $name): string => 'x-ui.'.$name, $specimen['names']), $components) !== []) {
                    $found[] = ['page' => $page, 'id' => $id];
                }
            }
        }

        return $found;
    }

    /**
     * Bir örneği, kaynak sayfasının hazırlığıyla birlikte derler.
     *
     * @param  array<string, mixed>  $data  Sayfa görünümünün aldığı veriler
     */
    public function render(string $page, string $id, array $data): string
    {
        $specimen = $this->specimen($page, $id);

        return $this->compile($page, $specimen['block'], $data, $specimen['block']);
    }

    /**
     * Yalnız örneğin sahnesi (başlık ve katalog çerçevesi olmadan): tam genişlik önizleme.
     *
     * @param  array<string, mixed>  $data
     */
    public function stage(string $page, string $id, array $data): string
    {
        $specimen = $this->specimen($page, $id);

        return $this->compile($page, $specimen['body'], $data, $specimen['block']);
    }

    /** @return array{names: list<string>, attributes: string, body: string, block: string} */
    private function specimen(string $page, string $id): array
    {
        return $this->page($page)[$id] ?? throw new RuntimeException("Unknown specimen \"{$page}/{$id}\".");
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  string  $block  Örneğin sayfadaki tam kaynağı: hazırlık bölümü bu bloğun öncesinden okunur
     */
    private function compile(string $page, string $source, array $data, string $block): string
    {
        $previous = View::shared('sgPage');
        View::share('sgPage', $page);

        try {
            return Blade::render($this->preamble($page, $block)."\n".$source, $data, deleteCachedView: false);
        } finally {
            View::share('sgPage', $previous);
        }
    }

    /**
     * Sayfanın `@use` satırları ve örnekten ÖNCE gelen `@php` blokları: hem `@section('page')` öncesindekiler hem de bölüm içinde
     * örneğin üstünde tanımlanan değişkenler (örnek bloğu kendi başına derlendiğinde bunlar yoksa tanımsız değişken hatası olurdu).
     */
    private function preamble(string $page, string $block): string
    {
        $source = $this->source($page);
        // Önceki örneklerin kendi içindeki `@php` blokları hazırlık sayılmaz (yalnız örnekler arasındaki ortak hazırlık).
        $head = (string) preg_replace(self::BLOCK, '', substr($source, 0, (int) strpos($source, $block)));

        preg_match_all('/^[ \t]*@use\([^\n]*\)[ \t]*$|^[ \t]*@php\n.*?^[ \t]*@endphp[ \t]*$/ms', $head, $matches);

        return implode("\n", $matches[0]);
    }

    private function source(string $page): string
    {
        $path = ($this->directory ?? resource_path('views/ds/styleguide'))."/{$page}.blade.php";

        return is_file($path) ? str_replace("\r\n", "\n", (string) file_get_contents($path)) : '';
    }

    private function dedent(string $body): string
    {
        $lines = explode("\n", rtrim($body));
        $indents = array_map(
            fn (string $line): int => strlen($line) - strlen(ltrim($line, ' ')),
            array_filter($lines, fn (string $line): bool => trim($line) !== ''),
        );
        $cut = $indents === [] ? 0 : min($indents);

        return trim(implode("\n", array_map(fn (string $line): string => substr($line, min($cut, strlen($line))), $lines)), "\n");
    }
}
