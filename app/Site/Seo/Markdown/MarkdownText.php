<?php

namespace App\Site\Seo\Markdown;

use App\Support\Seo\SiteIdentity;
use App\Support\Seo\Text;

/** Markdown ikizinin ortak yazım parçaları: birleştirme, bağlantı, liste ve tablo. Metinler tek satıra indirilir. */
final class MarkdownText
{
    /** @param  array<int, string|null>  $parts  Boş parçalar atlanır; kalanlar boş satırla ayrılır. */
    public static function join(array $parts, string $glue = "\n\n"): string
    {
        return implode($glue, array_filter(array_map(fn (?string $part): string => trim((string) $part), $parts), fn (string $part): bool => $part !== ''));
    }

    public static function heading(int $level, string $text): string
    {
        return str_repeat('#', $level).' '.Text::singleLine($text);
    }

    /** Site içi yol mutlak adrese çevrilir (ikizi okuyan istemcinin taban adresi yoktur); adres yoksa yalnız metin. */
    public static function link(string $label, ?string $href): string
    {
        $label = Text::singleLine($label);

        if (blank($href)) {
            return $label;
        }

        $url = str_starts_with($href, '/') && ! str_starts_with($href, '//') ? app(SiteIdentity::class)->url($href) : $href;

        return '['.str_replace(['[', ']'], ['\[', '\]'], $label).']('.str_replace([' ', ')'], ['%20', '%29'], $url).')';
    }

    /** @param  array<int, string|null>  $items  Her biri bir madde; boş olanlar atlanır. */
    public static function list(array $items): string
    {
        return self::join(array_map(fn (?string $item): string => blank($item) ? '' : '- '.$item, $items), "\n");
    }

    /**
     * @param  list<string>  $header
     * @param  list<list<string>>  $rows
     */
    public static function table(array $header, array $rows): string
    {
        $line = fn (array $cells): string => '| '.implode(' | ', array_map(fn (string $cell): string => str_replace('|', '\|', Text::singleLine($cell)), $cells)).' |';

        return implode("\n", [$line($header), $line(array_fill(0, count($header), '---')), ...array_map($line, $rows)]);
    }
}
