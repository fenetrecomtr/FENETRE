{{--
    Plana dahil olanlar: her lisansa dahil temel özellikler (dil dosyası) ve plana dahil ek modüller (profili yayımda olan modül profile bağlanır).
    Veri: $modules (PlanOffer::$modules), $limit (en çok kaç modül ayrı ayrı yazılır; null = hepsi).
    Kalan modül sayısı tekil/çoğul metni seçtirmek için burada hesaplanır; bileşen ":count" yer tutucusunu biçimli sayıyla doldurur.
--}}
@php
    $restCount = (($limit ?? null) === null) ? 0 : max(0, count($modules) - (int) $limit);
@endphp
<div class="ui-stack" data-gap="sm">
    <x-ui.plan.features :label="__('site_catalog.plan.core_label')" :items="array_map(fn (string $name): array => ['name' => $name], array_values(trans('site_catalog.plan.core')))" />

    <x-ui.plan.features :label="__('site_catalog.plan.includes')" :items="$modules" :limit="$limit ?? null" :more="trans_choice('site_catalog.plan.more_modules', $restCount, ['count' => ':count'])" />
</div>
