<?php

namespace App\Site\Rendering\Sections\Marketing\Support;

use App\Site\Rendering\SiteLinks;

/**
 * Blok düğme satırlarını (`label`, `url`, `style`) tasarım sisteminin eylem listesine çevirir
 * (bkz. `components/ui/section/shared/b-actions`). Bağlantılar `SiteLinks` ile güvenli ve dil-doğru hale gelir;
 * güvensiz adresli ya da etiketsiz satır atılır.
 */
final class ButtonRows
{
    public function __construct(private readonly SiteLinks $links) {}

    /**
     * @param  mixed  $rows  Blok verisindeki `buttons` listesi.
     * @return list<array{label: string, href: string, variant: string, external: bool}>
     */
    public function actions(mixed $rows, string $locale): array
    {
        $actions = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $action = $this->action($row['label'] ?? null, $row['url'] ?? null, $row['style'] ?? 'primary', $locale);

            if ($action !== null) {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    /**
     * Tek eylem: etiket boşsa ya da adres güvensizse null.
     *
     * @return array{label: string, href: string, variant: string, external: bool}|null
     */
    public function action(mixed $label, mixed $url, mixed $style, string $locale): ?array
    {
        $label = trim((string) $label);
        $link = $this->links->resolve(is_string($url) ? $url : null, $locale);

        if ($label === '' || $link === null) {
            return null;
        }

        return [
            'label' => $label,
            'href' => $link->href,
            // Dış bağlantı tasarım sisteminde "yeni sekme + rel" olarak çizilir (blok düğmelerinde ayrı yeni sekme alanı yoktur).
            'external' => $link->external,
            'variant' => $style === 'secondary' ? 'outline' : 'default',
        ];
    }
}
