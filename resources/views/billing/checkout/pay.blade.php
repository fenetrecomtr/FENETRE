{{--
    Ödeme bağlantısı sayfası (`/pay/{order}`): e-postayla gelen imzalı bağlantı. Sayfa yalnız sipariş özetini gösterir; ödeme oturumu
    "Şimdi Öde" düğmesinin POST'uyla açılır (e-posta tarayıcılarının ön yüklemesi sağlayıcıda oturum açmasın diye).
    Ödenmiş, süresi dolmuş ya da iptal edilmiş sipariş için düğme yerine durum açıklaması basılır.

    Veri: $order, $summary (`CheckoutSummary`), $payable, $reason (paid|cancelled|expired|null), $error, $startUrl, $accessUrl, $newOrderUrl.
--}}
@extends('billing.layouts.app')

@section('heading')
    <x-ui.page-header :title="__('site_checkout.page.pay.title')" :description="__('site_checkout.page.pay.description')" :breadcrumbs="$crumbs" />
@endsection

@section('body')
    <div class="ui-split">
        <div class="ui-split-main ui-stack">
            @if ($error)
                <x-ui.alert variant="destructive">{{ $error }}</x-ui.alert>
            @endif

            @if ($payable)
                @if ($order->expires_at)
                    <x-ui.text variant="caption">{{ __('site_checkout.pay.valid_until', ['date' => $order->expires_at->isoFormat('LLL')]) }}</x-ui.text>
                @endif

                {{-- Tek düğmeli ödeme başlatma: doğrulanacak alan yoktur; ret iletisi yukarıdaki uyarıdır. --}}
                <x-ui.form layout="plain" :action="$startUrl" data-checkout-once class="ui-actions">
                    <x-ui.button type="submit" icon="lock-closed">{{ __('site_checkout.actions.pay') }}</x-ui.button>
                </x-ui.form>

                <x-ui.text variant="caption">{{ __('site_checkout.summary.secure_note') }}</x-ui.text>
            @else
                <x-ui.alert :variant="$reason === 'paid' ? 'success' : 'warning'">{{ __('site_checkout.pay.reasons.'.$reason) }}</x-ui.alert>

                <div class="ui-actions">
                    @if ($reason === 'paid')
                        <x-ui.button :href="$accessUrl" icon="user-circle">{{ __('site_checkout.actions.open_portal') }}</x-ui.button>
                    @else
                        <x-ui.button :href="$newOrderUrl" icon="shopping-cart">{{ __('site_checkout.actions.new_order') }}</x-ui.button>
                    @endif
                </div>
            @endif

            @include('billing.checkout.partials.help')
        </div>

        @include('billing.checkout.partials.order')
    </div>
@endsection
