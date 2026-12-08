<?php

namespace App\Site\Rendering\Chrome;

use App\Site\Rendering\SiteLinks;
use App\Site\Settings\SiteSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Üst bardaki duyuru bandı: panelde açık, tarih aralığı içinde ve o dilde metni girilmiş duyuruyu verir. Başka dilin
 * metni gösterilmez (yanlış dilde duyuru çıkmaz). `id`, içeriğin özetidir: duyuru değişince kapatma kaydı geçersiz olur
 * ve duyuru ziyaretçilere yeniden görünür.
 */
final class AnnouncementBar
{
    public function __construct(
        private readonly SiteSettings $settings,
        private readonly SiteLinks $links,
    ) {}

    /**
     * @return array{id: string, text: string, href: string|null, target: string|null, rel: string|null, dismissible: bool}|null
     */
    public function for(string $locale, ?CarbonInterface $now = null): ?array
    {
        $announcement = $this->settings->announcement;
        $text = trim((string) ($announcement['text'][$locale] ?? ''));

        if ($text === '' || ! $this->isLive($now)) {
            return null;
        }

        $link = $this->links->resolve($announcement['url'] ?? null, $locale);
        $attributes = $link?->attributes() ?? [];

        return [
            'id' => substr(sha1($locale.'|'.$text.'|'.($link->href ?? '').'|'.($announcement['starts_at'] ?? '').'|'.($announcement['ends_at'] ?? '')), 0, 12),
            'text' => $text,
            'href' => $link?->href,
            'target' => $attributes['target'] ?? null,
            'rel' => $attributes['rel'] ?? null,
            'dismissible' => $announcement['dismissible'],
        ];
    }

    /** Duyuru açık mı ve şu an tarih aralığında mı (dilden bağımsız)? */
    public function isLive(?CarbonInterface $now = null): bool
    {
        $announcement = $this->settings->announcement;

        if (! $announcement['enabled']) {
            return false;
        }

        $now ??= CarbonImmutable::now();
        $starts = $this->moment($announcement['starts_at'] ?? null);
        $ends = $this->moment($announcement['ends_at'] ?? null);

        return ($starts === null || $starts->lte($now)) && ($ends === null || $ends->gt($now));
    }

    /** Panel tarihleri uygulama saat diliminde saklanır. */
    private function moment(?string $value): ?CarbonImmutable
    {
        return filled($value) ? CarbonImmutable::parse($value, (string) config('app.timezone')) : null;
    }
}
