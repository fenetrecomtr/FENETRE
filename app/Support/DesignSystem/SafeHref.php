<?php

namespace App\Support\DesignSystem;

/**
 * Bağlantı adresi güvenliğinin ve dış bağlantı niteliklerinin tek kaynağı (tüm `x-ui.*` bağlantıları bunu kullanır).
 *
 * Adresler panelden düzenlenebilir veri olabilir; bu yüzden betik çalıştıran şemalar (`javascript:`, `data:`, `vbscript:`) reddedilir
 * ve adres `#` olur. Tarayıcılar şema içindeki boşluk/denetim karakterlerini yok sayar (`java\tscript:`), bu yüzden şema bunlar
 * ayıklandıktan sonra denetlenir. Dış bağlantı kararı (yeni sekme + güvenli `rel`) da burada verilir; böylece düğme, bağlantı,
 * menü ve section eylemleri aynı niteliği üretir.
 */
final class SafeHref
{
    /** Tarayıcının çalıştıracağı şemalar. */
    private const BLOCKED_SCHEMES = '/^(?:javascript|data|vbscript):/i';

    /** Güvenliyse kırpılmış adres, değilse `#`. */
    public static function clean(mixed $href): string
    {
        if (! is_string($href)) {
            return '#';
        }

        $trimmed = trim($href);
        $probe = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $trimmed);

        return $trimmed !== '' && preg_match(self::BLOCKED_SCHEMES, $probe) !== 1 ? $trimmed : '#';
    }

    /**
     * `<a>` öğesinin ortak nitelikleri: güvenli `href`, geçerli sayfa işareti ve dış bağlantı niteliği.
     *
     * @return array{href: string, aria-current: ?string, target: ?string, rel: ?string}
     */
    public static function attributes(mixed $href, bool $external = false, bool $current = false): array
    {
        return [
            'href' => self::clean($href),
            'aria-current' => $current ? 'page' : null,
            'target' => $external ? '_blank' : null,
            'rel' => $external ? 'noopener noreferrer' : null,
        ];
    }
}
