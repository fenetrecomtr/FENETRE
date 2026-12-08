{{--
    Sipariş özeti bloğu: sunucuda hesaplanmış kalemler, indirim, vergi ve toplam; kupon/vergi sorunları. Sayfada ve (betik varken)
    `summary` ucundan dönen parçada aynı şablon basılır. Beklenen toplam alanı `form` niteliğiyle ödeme formuna bağlıdır; böylece
    özet kartında durabilir. Düğmeler `partials/actions.blade.php` parçasındadır (koşul onayından sonra gelirler).

    Veri: $form (`CheckoutForm`), $summary (`CheckoutSummary`|null), $blocker, $couponProblem (ileti metni|null).
--}}
@php
    $quote = $form->preview?->quote;
@endphp

@if ($summary)
    {{-- Tutarlar güncel değilse (yenileme başarısız) betik bu satırı gösterir ve tutarları soluklaştırır. --}}
    <p data-checkout-stale-mark hidden><x-ui.badge variant="warning" icon="exclamation-triangle">{{ __('site_checkout.summary.not_current') }}</x-ui.badge></p>

    <div class="ui-stack" data-stale-target>
        @include('billing.checkout.partials.totals', ['summary' => $summary])
    </div>

    {{-- Siparişin onaylayacağı tutar: sunucu fiyatı değişmişse sipariş reddedilir ve müşteri yeni özeti görür. --}}
    <input type="hidden" name="expected_total" value="{{ $summary->totalAmount }}" form="checkout-form">

    @if ($quote?->coupon)
        <x-ui.badge variant="success" icon="ticket">{{ __('site_checkout.summary.coupon_applied', ['code' => $quote->coupon->code]) }}</x-ui.badge>
    @endif
@else
    <x-ui.text variant="caption">{{ __('site_checkout.summary.empty') }}</x-ui.text>
@endif

@if ($couponProblem)
    <x-ui.alert variant="warning" icon="ticket">{{ $couponProblem }}</x-ui.alert>
@endif

@if ($blocker)
    <x-ui.alert variant="destructive">{{ $blocker }}</x-ui.alert>
@endif
