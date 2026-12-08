<?php

namespace App\Support\Seo\Html;

use App\Support\Seo\Data\ResolvedSeo;
use Illuminate\Support\HtmlString;

/**
 * `<head>` SEO etiketlerini sabit sırada ve girintili üretir: title, description, canonical, robots, hreflang,
 * tema rengi, doğrulama, Open Graph, Twitter ve JSON-LD. Tüm değerler kaçışlıdır; boş değerler yazılmaz.
 */
final class HtmlTags
{
    private const INDENT = '    ';

    public function render(ResolvedSeo $seo, ?string $jsonLd = null, int $depth = 2): HtmlString
    {
        $lines = [
            '<title>'.e($seo->title).'</title>',
            $this->meta('description', $seo->description),
            $this->tag('link', ['rel' => 'canonical', 'href' => $seo->canonicalUrl]),
            $this->meta('robots', $seo->robots),
            ...array_map(fn (array $alt): string => $this->tag('link', ['rel' => 'alternate', 'hreflang' => $alt['hreflang'], 'href' => $alt['href']]), $seo->alternates),
            $this->meta('theme-color', $seo->themeColor),
            ...array_map(fn (string $name, string $code): string => $this->meta($name, $code), array_keys($seo->verification), $seo->verification),
            ...$this->openGraph($seo),
            ...$this->twitter($seo),
        ];

        if ($jsonLd !== null && $jsonLd !== '') {
            $lines[] = '<script type="application/ld+json">';
            array_push($lines, ...explode("\n", $jsonLd));
            $lines[] = '</script>';
        }

        $pad = str_repeat(self::INDENT, $depth);

        return new HtmlString(implode("\n", array_map(fn (string $line): string => $pad.$line, array_values(array_filter($lines, fn (?string $line): bool => $line !== null && $line !== '')))));
    }

    /** @return list<string> */
    private function openGraph(ResolvedSeo $seo): array
    {
        $og = $seo->og;
        $lines = [
            $this->property('og:type', $og['type']),
            $this->property('og:title', $og['title']),
            $this->property('og:description', $og['description']),
            $this->property('og:url', $og['url']),
            $this->property('og:site_name', $og['siteName']),
            $this->property('og:locale', $og['locale']),
            ...array_map(fn (string $locale): string => $this->property('og:locale:alternate', $locale), $og['localeAlternates']),
        ];

        if ($og['image'] !== null) {
            array_push(
                $lines,
                $this->property('og:image', $og['image']['url']),
                $this->property('og:image:width', $og['image']['width'] !== null ? (string) $og['image']['width'] : null),
                $this->property('og:image:height', $og['image']['height'] !== null ? (string) $og['image']['height'] : null),
                $this->property('og:image:alt', $og['image']['alt']),
            );
        }

        return $lines;
    }

    /** @return list<string> */
    private function twitter(ResolvedSeo $seo): array
    {
        $twitter = $seo->twitter;

        return [
            $this->meta('twitter:card', $twitter['card']),
            $this->meta('twitter:site', $twitter['site']),
            $this->meta('twitter:creator', $twitter['creator']),
            $this->meta('twitter:title', $twitter['title']),
            $this->meta('twitter:description', $twitter['description']),
            $this->meta('twitter:image', $twitter['image']),
            $this->meta('twitter:image:alt', $twitter['imageAlt']),
        ];
    }

    private function meta(string $name, ?string $content): string
    {
        return $this->tag('meta', ['name' => $name, 'content' => $content]);
    }

    private function property(string $property, ?string $content): string
    {
        return $this->tag('meta', ['property' => $property, 'content' => $content]);
    }

    /**
     * Boş öznitelik içeren etiket üretilmez (boş dize döner).
     *
     * @param  array<string, ?string>  $attributes
     */
    private function tag(string $name, array $attributes): string
    {
        foreach ($attributes as $value) {
            if ($value === null || $value === '') {
                return '';
            }
        }

        $pairs = array_map(fn (string $key, string $value): string => $key.'="'.e($value).'"', array_keys($attributes), $attributes);

        return '<'.$name.' '.implode(' ', $pairs).'>';
    }
}
