<?php

namespace App\Site\Blog;

/**
 * Yazı paylaşım bağlantıları: yalnız düz bağlantılardır; üçüncü taraf betik, düğme ya da izleyici yüklenmez.
 * Ağ adları özel addır (çevrilmez); bağlantı metni çeviri dosyasından gelir.
 */
final class ShareLinks
{
    /** Ağ anahtarı => görünen ad ve adres kalıbı (`:url`, `:title` yer tutucuları kaçışlı değerle dolar). */
    private const NETWORKS = [
        'linkedin' => ['name' => 'LinkedIn', 'pattern' => 'https://www.linkedin.com/sharing/share-offsite/?url=:url'],
        'x' => ['name' => 'X', 'pattern' => 'https://x.com/intent/post?url=:url&text=:title'],
        'facebook' => ['name' => 'Facebook', 'pattern' => 'https://www.facebook.com/sharer/sharer.php?u=:url'],
    ];

    /**
     * @return list<array{key: string, name: string, label: string, href: string, external: bool}>
     */
    public function for(string $url, string $title, string $locale): array
    {
        $links = [];

        foreach (self::NETWORKS as $key => $network) {
            $links[] = [
                'key' => $key,
                'name' => $network['name'],
                'label' => __('site_blog.share.on_network', ['network' => $network['name']], $locale),
                'href' => strtr($network['pattern'], [':url' => rawurlencode($url), ':title' => rawurlencode($title)]),
                'external' => true,
            ];
        }

        $links[] = [
            'key' => 'email',
            'name' => __('site_blog.share.email', [], $locale),
            'label' => __('site_blog.share.by_email', [], $locale),
            'href' => 'mailto:?subject='.rawurlencode($title).'&body='.rawurlencode($url),
            'external' => false,
        ];

        return $links;
    }
}
