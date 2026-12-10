<?php

namespace App\Site\Rendering\Sections\Catalog;

use App\Site\Catalog\Data\PlanOffer;
use App\Site\Catalog\PlanCatalog;
use App\Site\Catalog\ReadsBlockData;
use App\Site\Catalog\SectionKit;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * `plan_cards` bloğu: öne çıkan ya da editörün seçtiği planların dikey kartları (ana sayfa, tanıtım sayfaları).
 * Plan kodları verildiyse yalnız onlar, verilen sırayla; verilmediyse öne çıkan planlar, o da yoksa tüm etkin planlar.
 * Fiyatlar sayfadaki seçimle (`?currency=`, `?period=`) uyumludur; seçici bu blokta basılmaz.
 */
final class PlanCardsMapper implements SectionMapper
{
    use ReadsBlockData;

    /** Kartta ayrı ayrı sayılan dahil modül sayısı; fazlası "+N modül daha" olarak özetlenir. */
    private const VISIBLE_MODULES = 5;

    public function __construct(
        private readonly SectionKit $kit,
        private readonly PlanCatalog $plans,
        private readonly HeadingOutline $outline,
    ) {}

    public function key(): string
    {
        return 'plan_cards';
    }

    public function render(array $data, SiteContext $context): Htmlable
    {
        $plans = $this->plans->chosen($context, $this->texts($data, 'plan_codes'));

        if ($plans === []) {
            return new HtmlString('');
        }

        return view('site.catalog.sections.plan-cards', [
            ...$this->kit->shared($context, withControls: false),
            'uid' => $this->outline->for($context)->claim('plans-'.substr(md5(implode('|', array_map(fn (PlanOffer $plan): string => $plan->code, $plans))), 0, 8)),
            'title' => $this->kit->heading($this->text($data, 'title'), 'site_catalog.plan_cards.title', $context),
            'intro' => $this->text($data, 'intro'),
            'note' => $this->kit->noteOnce($context),
            'plans' => $plans,
            'visibleModules' => self::VISIBLE_MODULES,
        ]);
    }
}
