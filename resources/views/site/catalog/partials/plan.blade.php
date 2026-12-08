{{--
    Katalog planı: `PlanOffer`'ı tasarım sisteminin plan bileşenine (`x-ui.plan`) bağlar. Her planda özet (katalog açıklaması), her lisansa
    dahil temel özellikler ve varsa plana dahil ek modüller yazılır; hiçbir planın "dahil olanlar" alanı boş kalmaz.
    Veri: $plan (PlanOffer), $layout (card | row), $limit (en çok kaç modül ayrı ayrı yazılır; null = hepsi), $anchor (satır kimliği, isteğe bağlı).
--}}
<x-ui.plan :id="$anchor ?? null" :name="$plan->name" :description="$plan->description" :layout="$layout" :featured="$plan->featured">
    @include('site.catalog.partials.plan-includes', ['modules' => $plan->modules, 'limit' => $limit])

    <x-slot:price>
        <x-ui.price :amount="$plan->isPriced() ? $plan->price : null" :period="$plan->period" :ask="__('site_catalog.price.on_request')" :note="$plan->priceNote($locale)" />
    </x-slot:price>

    <x-slot:actions>
        <x-ui.button :href="$plan->cta->href" :variant="$plan->cta->primary ? 'default' : 'outline'" full>{{ $plan->cta->label }}</x-ui.button>
        @if ($plan->profileHref)
            <x-ui.link :href="$plan->profileHref" variant="muted" hit>{{ __('site_catalog.plan.details') }}</x-ui.link>
        @endif
    </x-slot:actions>
</x-ui.plan>
