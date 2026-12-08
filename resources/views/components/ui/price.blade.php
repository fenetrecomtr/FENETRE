{{--
    Fiyat: biçimlendirilmiş tutar + dönem eki; tutar yoksa (teklif usulü) yönlendirme metni; isteğe bağlı kısa not (deneme süresi, durum).
    Tutar hesaplamaz ve biçimlendirmez: yerel para biçimini çağıran verir.

    Props:  amount  Biçimli tutar ya da null
            value   Makine okunur sayı (ör. "149.00"); verilirse tutar `<data value>` içinde yazılır (arama motoru ve araçlar için)
            period  Dönem eki ("/ ay") ya da null
            note    Fiyatın altındaki kısa not
            ask     Tutar yokken yazılan metin (varsayılan genel "Teklif Alın")
            compareAt  Karşılaştırma (eski) fiyat; üstü çizili gösterilir, ekran okuyucuya "Önceki fiyat" öneki okunur; biçimli tutar verilir
            size    lg (varsayılan) | md
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'amount' => null,
    'value' => null,
    'period' => null,
    'note' => null,
    'ask' => null,
    'compareAt' => null,
    'size' => 'lg',
])

@php
    $size = DataVariants::for('price')->size($size);
@endphp

<div {{ $attributes->merge(['class' => 'ui-price', 'data-size' => $size]) }}>
    <p class="ui-price-line">
        @if (filled($amount))
            @if (filled($compareAt))
                <del class="ui-price-compare"><span class="ui-sr-only">{{ __('ds_primitives.price_was') }}</span> {{ $compareAt }}</del>
            @endif
            @if (filled($value))
                <data class="ui-price-amount" value="{{ $value }}">{{ $amount }}</data>
            @else
                <span class="ui-price-amount">{{ $amount }}</span>
            @endif
            @if (filled($period))
                <span class="ui-price-period">{{ $period }}</span>
            @endif
        @else
            <span class="ui-price-amount" data-ask>{{ $ask ?? __('ds_data.price_on_request') }}</span>
        @endif
    </p>
    @if (filled($note))
        <p class="ui-price-note">{{ $note }}</p>
    @endif
</div>
