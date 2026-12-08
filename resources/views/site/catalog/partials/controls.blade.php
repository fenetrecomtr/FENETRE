{{--
    Fiyat seçicisi: para birimi ve dönem. JavaScript gerekmez; düz GET formudur (`?currency=EUR&period=yearly`).
    Seçenekler planlarda gerçekten fiyatlanmış değerlerdir; kanonik adres her zaman sorgusuzdur. Yıllık seçeneği,
    saklı fiyatlardan türeyen pozitif tasarruf varsa en yüksek yüzdeyi de yazar.
    Veri: $selection (PriceSelection), $action (sayfanın sorgusuz yolu), $locale, $annualPercent (int|null).
--}}
<x-ui.form method="get" layout="inline" :action="$action" :aria-label="__('site_catalog.controls.label')">
    @if ($selection->showsCurrencies())
        <x-ui.field for="catalog-currency" :label="__('site_catalog.controls.currency')">
            <x-ui.select id="catalog-currency" name="currency">
                @foreach ($selection->currencies as $code)
                    <option value="{{ $code }}" @selected($code === $selection->currency)>{{ $code }} · {{ __('catalog.currencies.'.$code) }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>
    @endif

    @if ($selection->showsPeriods())
        <x-ui.field for="catalog-period" :label="__('site_catalog.controls.period')">
            <x-ui.select id="catalog-period" name="period">
                @foreach ($selection->periods as $period)
                    <option value="{{ $period->value }}" @selected($period === $selection->period)>{{ $period === \App\Enums\BillingPeriod::Yearly && $annualPercent !== null ? __('site_catalog.annual.option', ['period' => __('catalog.periods.'.$period->value), 'percent' => $annualPercent]) : __('catalog.periods.'.$period->value) }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>
    @endif

    <x-ui.button type="submit" variant="outline">{{ __('site_catalog.controls.apply') }}</x-ui.button>
</x-ui.form>
