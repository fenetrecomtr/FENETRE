<?php

namespace App\Site\Rendering\Sections\Catalog;

use App\Enums\Cms\CatalogSubject;
use App\Site\Catalog\CatalogLinks;
use App\Site\Catalog\Data\CompareMatrix;
use App\Site\Catalog\Data\PlanOffer;
use App\Site\Catalog\FeatureMatrix;
use App\Site\Catalog\ReadsBlockData;
use App\Site\Catalog\SectionKit;
use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;

/**
 * `compare_table` bloğu: planlar x özellik grupları karşılaştırma matrisi (tasarım sisteminin `pricing-compare` bölümü).
 * Matris yoksa (plan ya da özellik satırı tanımlı değil) matris yerine boş durum basılır; sayfa yalnız başlıkla kalmaz.
 */
final class CompareTableMapper implements SectionMapper
{
    use ReadsBlockData;

    public function __construct(
        private readonly SectionKit $kit,
        private readonly FeatureMatrix $matrix,
        private readonly CatalogLinks $links,
    ) {}

    public function key(): string
    {
        return 'compare_table';
    }

    public function render(array $data, SiteContext $context): Htmlable
    {
        $matrix = $this->matrix->build($context);

        if ($matrix === null) {
            return view('site.catalog.sections.compare-empty', [
                ...$this->kit->shared($context, withControls: false),
                'pricingHref' => $this->links->index($context, CatalogSubject::Plan),
                'contactHref' => $this->links->contact($context),
            ]);
        }

        return view('site.catalog.sections.compare-table', [
            ...$this->kit->shared($context, withControls: true),
            'uid' => 'compare-table',
            'note' => $this->kit->noteOnce($context),
            'title' => $this->kit->heading($this->text($data, 'title'), 'site_catalog.compare.title', $context),
            'intro' => $this->text($data, 'intro'),
            'columns' => $this->columns($matrix, $context),
            'groups' => $matrix->groups,
        ]);
    }

    /**
     * Matris plan sütunlarını `pricing-compare` bileşeninin sözleşmesine çevirir; fiyatı olmayan plan "teklif alın" yazar.
     *
     * @return list<array{name: string, price: string, period: ?string, summary: ?string, note: ?string, cta: array{label: string, href: string}, featured: bool}>
     */
    private function columns(CompareMatrix $matrix, SiteContext $context): array
    {
        return array_map(fn (PlanOffer $plan): array => [
            'name' => $plan->name,
            'price' => $plan->price ?? __('site_catalog.price.on_request', [], $context->locale),
            'period' => $plan->period,
            'summary' => $plan->description,
            'note' => $plan->annual?->note,
            'cta' => ['label' => $plan->cta->label, 'href' => $plan->cta->href],
            'featured' => $plan->featured,
        ], $matrix->plans);
    }
}
