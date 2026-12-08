<?php

namespace App\Support\Seo\Templates;

use App\Support\Seo\SiteIdentity;

/**
 * `%değişken%` şablon motoru. Bilinmeyen değişken boş metne dönüşür ve `unknown()` ile sorgulanabilir;
 * çıktıdan HTML etiketleri atılır ve boşluklar sadeleştirilir (metin kesilmez).
 */
final class TemplateRenderer
{
    /** İzinli değişken kataloğu. */
    public const VARIABLES = [
        'site_name', 'brand_name', 'title', 'excerpt', 'category', 'author', 'date', 'modified', 'year',
        'sep', 'page', 'price', 'currency', 'plan_name', 'module_name', 'tagline', 'locale_name',
    ];

    public function __construct(private readonly SiteIdentity $site) {}

    /**
     * @param  array<string, string>  $variables  Sayfaya özgü değerler; sistem değişkenlerini ezmez.
     */
    public function render(string $template, array $variables = [], ?string $locale = null): string
    {
        $values = [...$this->systemVariables($locale), ...$variables];

        $text = preg_replace_callback('/%([a-z_]+)%/', function (array $match) use ($values): string {
            return in_array($match[1], self::VARIABLES, true) ? (string) ($values[$match[1]] ?? '') : '';
        }, $template) ?? $template;

        // Yalnız ASCII boşlukları sadeleşir: `\s` (u bayrağıyla) U+00A0'ı da yutar; Fransızca ': ; ? !' öncesi bölünmez boşluk korunmalıdır.
        $text = trim((string) preg_replace('/[ \t\r\n\f]+/', ' ', strip_tags($text)), " \t\r\n\f");

        // Boş değişken yüzünden başta/sonda kalan ayırıcıları temizler.
        $separator = preg_quote($values['sep'], '/');

        return trim((string) preg_replace('/^(\s*'.$separator.'\s*)+|(\s*'.$separator.'\s*)+$/u', '', $text));
    }

    /**
     * Şablonda kullanılan ama katalogda olmayan değişkenler (denetim uyarısı için).
     *
     * @return list<string>
     */
    public function unknown(string $template): array
    {
        preg_match_all('/%([a-z_]+)%/', $template, $matches);

        return array_values(array_unique(array_diff($matches[1], self::VARIABLES)));
    }

    /** @return array<string, string> */
    private function systemVariables(?string $locale): array
    {
        $locale ??= $this->site->defaultLocale();

        return [
            'site_name' => $this->site->name(),
            'brand_name' => $this->site->brand(),
            'year' => (string) now()->year,
            'sep' => $this->site->seo->title_separator,
            'tagline' => $this->site->localized($this->site->seo->default_description, $locale),
            'locale_name' => config('locales.supported')[$locale] ?? $locale,
        ];
    }
}
