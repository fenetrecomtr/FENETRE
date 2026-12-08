{{--
    Plana dahil olanlar: her lisansa dahil temel özellikler (dil dosyası) ve plana dahil ek modüller (profili yayımda olan modül profile bağlanır).
    Veri: $modules (PlanOffer::$modules), $limit (en çok kaç modül ayrı ayrı yazılır; null = hepsi).
--}}
<div class="ui-stack" data-gap="sm">
    <x-ui.plan.features :label="__('site_catalog.plan.core_label')" :items="array_map(fn (string $name): array => ['name' => $name], array_values(trans('site_catalog.plan.core')))" />

    <x-ui.plan.features :label="__('site_catalog.plan.includes')" :items="$modules" :limit="$limit ?? null" :more="__('site_catalog.plan.more_modules', ['count' => ':count'])" />
</div>
