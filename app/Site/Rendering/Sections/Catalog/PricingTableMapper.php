<?php

namespace App\Site\Rendering\Sections\Catalog;

use App\Site\Catalog\PlanCatalog;
use App\Site\Catalog\ReadsBlockData;
use App\Site\Catalog\SectionKit;
use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * `pricing_table` bloğu (fiyat sayfası): tüm etkin planlar, fiyatları ve dahil modülleri; plan başına yatay bir satır.
 * Para birimi/dönem seçicisi (panelde açıksa) bu blokta, dipnot ve vergi notu altta basılır.
 */
final class PricingTableMapper implements SectionMapper
{
    use ReadsBlockData;

    public function __construct(
        private readonly SectionKit $kit,
        private readonly PlanCatalog $plans,
    ) {}

    public function key(): string
    {
        return 'pricing_table';
    }

    public function render(array $data, SiteContext $context): Htmlable
    {
        $plans = $this->plans->offers($context);

        if ($plans === []) {
            return new HtmlString('');
        }

        return view('site.catalog.sections.pricing-table', [
            ...$this->kit->shared($context, withControls: true),
            'uid' => 'pricing-table',
            'note' => $this->kit->noteOnce($context),
            'title' => $this->kit->heading($this->text($data, 'title'), 'site_catalog.pricing_table.title', $context),
            'intro' => $this->text($data, 'intro'),
            'footnote' => $this->text($data, 'footnote'),
            'plans' => $plans,
        ]);
    }
}
