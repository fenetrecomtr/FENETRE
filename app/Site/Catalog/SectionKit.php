<?php

namespace App\Site\Catalog;

use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlPolicy;

/**
 * Katalog bloklarının (plan kartları, fiyat tablosu, karşılaştırma, modül ızgarası) ortak görünüm verisi: stil bağlantısı,
 * fiyat seçimi, fiyat seçicisinin ve vergi notunun sayfada bir kez basılması. Eşleyiciler bunu bileşim yoluyla kullanır.
 */
final class SectionKit
{
    public function __construct(
        private readonly CatalogAssets $assets,
        private readonly PriceSelector $selector,
        private readonly PriceNote $note,
        private readonly PageMemo $memo,
        private readonly SiteUrlPolicy $policy,
        private readonly PlanCatalog $plans,
    ) {}

    /**
     * Görünümlere ortak veri.
     *
     * @param  bool  $withControls  Bu blok fiyat seçicisini basabilir mi? Sayfada yalnız ilk uygun blok basar.
     * @return array<string, mixed>
     */
    public function shared(SiteContext $context, bool $withControls): array
    {
        $selection = $this->selector->for($context);

        return [
            'assets' => $this->assets->tags($context),
            'selection' => $selection,
            'locale' => $context->locale,
            'showControls' => $withControls && $selection->hasControls() && $this->memo->claim($context, 'controls'),
            'annualPercent' => $withControls && $selection->showsPeriods() ? $this->plans->bestAnnualPercent($context) : null,
            'action' => $this->policy->path($context->locale, $context->path),
            'note' => $this->note->text($context->locale),
        ];
    }

    /** Vergi notu sayfada bir kez yazılır: ilk isteyen fiyat bloğu alır, sonrakiler null görür. */
    public function noteOnce(SiteContext $context): ?string
    {
        return $this->memo->claim($context, 'note') ? $this->note->text($context->locale) : null;
    }

    /** Bölüm başlığı: editörün girdiği, yoksa dil dosyasındaki varsayılan. */
    public function heading(?string $own, string $fallbackKey, SiteContext $context): string
    {
        return $own ?? __($fallbackKey, [], $context->locale);
    }
}
