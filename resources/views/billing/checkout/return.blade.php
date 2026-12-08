{{--
    Ödeme sonucu: sağlayıcıdan dönüş ve vazgeçme sayfası (tek şablon, durum sorgulamalı). Sonuç tarayıcı verisinden değil,
    sağlayıcıdan okunan sipariş/ödeme kaydından çözülür; sayfa istenildiği kadar yenilenebilir (ikinci sipariş, fatura ya da anahtar üretmez).
    Sonuç beklenirken sayfa betiksiz kendini yeniler (`<meta http-equiv="refresh">`).

    Veri: $outcome (`CheckoutOutcome`), $result (sonuç anahtarı: success|activating|processing|failed|incomplete|abandoned|expired|cancelled|review),
          $order, $summary (`CheckoutSummary`), $retryUrl, $newOrderUrl, $portalUrl, $invoiceUrl, $refreshSeconds.
--}}
@extends('billing.layouts.app')

@php
    /** Sonuç anahtarı -> rozet/ikon tonu. */
    $tones = [
        'success' => ['variant' => 'success', 'icon' => 'check-circle'],
        'activating' => ['variant' => 'info', 'icon' => 'arrow-path'],
        'processing' => ['variant' => 'info', 'icon' => 'clock'],
        'failed' => ['variant' => 'destructive', 'icon' => 'x-circle'],
        'incomplete' => ['variant' => 'warning', 'icon' => 'exclamation-triangle'],
        'abandoned' => ['variant' => 'warning', 'icon' => 'exclamation-triangle'],
        'expired' => ['variant' => 'warning', 'icon' => 'clock'],
        'cancelled' => ['variant' => 'warning', 'icon' => 'no-symbol'],
        'review' => ['variant' => 'warning', 'icon' => 'shield-check'],
    ];
    $tone = $tones[$result];
    $success = $result === 'success';
@endphp

@if ($refreshSeconds)
    @push('head')
        <meta http-equiv="refresh" content="{{ $refreshSeconds }}">
    @endpush
@endif

@section('heading')
    <x-ui.page-header :title="__('site_checkout.result.'.$result.'.title')" :description="__('site_checkout.result.'.$result.'.description')" :breadcrumbs="$crumbs">
        <x-slot:meta>
            <x-ui.badge :variant="$tone['variant']" :icon="$tone['icon']">{{ __('site_checkout.result.'.$result.'.badge') }}</x-ui.badge>
        </x-slot:meta>
    </x-ui.page-header>
@endsection

@section('body')
    <div class="ui-split">
        <div class="ui-split-main ui-stack">
            @if ($refreshSeconds)
                <x-ui.alert variant="info" icon="arrow-path">{{ __('site_checkout.result.refreshing') }}</x-ui.alert>
            @elseif ($outcome->delayed)
                <x-ui.alert variant="info" icon="clock">{{ __('site_checkout.result.delayed') }}</x-ui.alert>
            @endif

            @if ($success)
                <x-ui.card as="section" aria-labelledby="checkout-next-title">
                    <x-ui.card.header>
                        <x-ui.card.title as="h2" id="checkout-next-title">{{ __('site_checkout.next.title') }}</x-ui.card.title>
                    </x-ui.card.header>
                    <x-ui.card.content class="ui-stack">
                        @if ($outcome->licenseKey)
                            <x-ui.code-block :code="$outcome->licenseKey" :title="__('site_checkout.next.license_key')" />
                            <x-ui.text variant="caption">{{ __('site_checkout.next.license_key_note') }}</x-ui.text>
                        @elseif ($order->license_id)
                            <x-ui.text variant="caption">{{ __('site_checkout.next.license_emailed', ['email' => $order->bill_email]) }}</x-ui.text>
                        @endif

                        @if ($outcome->invoice)
                            <x-ui.text variant="caption">{{ __('site_checkout.next.invoice', ['number' => $outcome->invoice->number]) }}</x-ui.text>
                        @else
                            <x-ui.text variant="caption">{{ __('site_checkout.next.invoice_pending', ['email' => $order->bill_email]) }}</x-ui.text>
                        @endif

                        <x-ui.text variant="caption">{{ __('site_checkout.next.portal') }}</x-ui.text>

                        <div class="ui-actions">
                            @if ($portalUrl)
                                <x-ui.button :href="$portalUrl" icon="user-circle">{{ __('site_checkout.actions.open_portal') }}</x-ui.button>
                            @endif
                            @if ($invoiceUrl)
                                <x-ui.button :href="$invoiceUrl" variant="outline" icon="document-arrow-down">{{ __('site_checkout.actions.download_invoice') }}</x-ui.button>
                            @endif
                        </div>
                    </x-ui.card.content>
                </x-ui.card>
            @elseif ($retryUrl || in_array($result, ['expired', 'cancelled', 'failed', 'incomplete', 'abandoned'], true))
                <div class="ui-actions">
                    @if ($retryUrl)
                        {{-- Tek düğmeli yeniden deneme: doğrulanacak alan yoktur. --}}
                        <x-ui.form layout="plain" :action="$retryUrl">
                            <x-ui.button type="submit" icon="credit-card">{{ __('site_checkout.actions.retry') }}</x-ui.button>
                        </x-ui.form>
                    @endif
                    <x-ui.button :href="$newOrderUrl" variant="outline" icon="shopping-cart">{{ __('site_checkout.actions.new_order') }}</x-ui.button>
                </div>
            @endif

            @include('billing.checkout.partials.help')
        </div>

        @include('billing.checkout.partials.order')
    </div>
@endsection
