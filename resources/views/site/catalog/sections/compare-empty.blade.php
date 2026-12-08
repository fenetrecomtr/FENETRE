{{--
    Karşılaştırma matrisi yokken (plan ya da özellik satırı tanımlı değil) boş durum: sayfa yalnız başlıkla kalmaz; ziyaretçi
    fiyatlara ve iletişime yönlendirilir.
    Veri: $assets, $pricingHref (fiyat sayfası yayımda değilse null), $contactHref.
--}}
{!! $assets !!}
<div class="ui-page-body">
    <x-ui.empty-state
        variant="dashed"
        icon="table-cells"
        as="h2"
        :title="__('site_catalog.compare.empty_title')"
        :description="__('site_catalog.compare.empty_text')"
    >
        <x-slot:actions>
            @if ($pricingHref !== null)
                <x-ui.button :href="$pricingHref">{{ __('site_catalog.compare.empty_pricing') }}</x-ui.button>
            @endif
            <x-ui.button :href="$contactHref" :variant="$pricingHref !== null ? 'outline' : 'default'">{{ __('site_catalog.plan.contact') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.empty-state>
</div>
