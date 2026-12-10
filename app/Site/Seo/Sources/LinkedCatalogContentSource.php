<?php

namespace App\Site\Seo\Sources;

use App\Enums\Cms\CatalogSubject;
use App\Models\Cms\CatalogProfile;
use App\Site\Routing\SiteUrlGenerator;
use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\Geo\Sources\ContentSource;
use App\Support\Seo\SiteIdentity;

/**
 * Plan ve modül bölümlerinin bağlantılarını yol dizininden verir. Metin ve fiyat satırları sarılan kaynaktan gelir;
 * yalnız adres (HTML ve Markdown ikizi; llms.txt ikize bağlanır), katalog profilinin o dilde yayımlı sayfasına bağlanır (profili olmayan öğe bağlantısız kalır ve
 * llms.txt'de listelenmez).
 */
final class LinkedCatalogContentSource implements ContentSource
{
    public function __construct(
        private readonly ContentSource $inner,
        private readonly CatalogSubject $subject,
        private readonly SiteUrlGenerator $urls,
    ) {}

    public function key(): string
    {
        return $this->inner->key();
    }

    public function label(string $locale): string
    {
        return $this->inner->label($locale);
    }

    public function items(string $locale, SiteIdentity $site): iterable
    {
        $urls = [];
        $twins = [];

        $models = $this->subject->modelClass()::query()->where('is_active', true)->get();

        // Profiller tek sorguda alınır (öğe başına sorgu yok).
        $profiles = CatalogProfile::query()
            ->where('profilable_type', $this->subject->value)
            ->whereIn('profilable_id', $models->modelKeys())
            ->get()
            ->keyBy('profilable_id');

        foreach ($models as $model) {
            $profile = $profiles->get($model->getKey());

            $name = (string) $model->getTranslation('name', $locale, true);
            $urls[$name] = $profile === null ? null : $this->urls->url($profile, $locale);
            $twins[$name] = $profile === null ? null : $this->urls->markdownUrl($profile, $locale);
        }

        foreach ($this->inner->items($locale, $site) as $item) {
            yield new LlmsItem($item->title, $urls[$item->title] ?? null, $item->summary, $item->markdown, $item->updatedAt, $twins[$item->title] ?? null);
        }
    }
}
