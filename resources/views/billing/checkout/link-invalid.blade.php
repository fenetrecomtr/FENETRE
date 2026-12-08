{{--
    Geçersiz ya da süresi dolmuş ödeme bağlantısı (403). Siparişe dair hiçbir bilgi göstermez; yeni sipariş ve iletişim yolu sunar.
    Veri: $chrome (iletişim e-postası için).
--}}
@extends('billing.layouts.app')

@section('heading')
    <x-ui.page-header :title="__('site_checkout.link_invalid.title')" :description="__('site_checkout.link_invalid.description')" :breadcrumbs="$crumbs" />
@endsection

@section('body')
    <x-ui.empty-state
        variant="card"
        icon="link-slash"
        as="h2"
        :title="__('site_checkout.link_invalid.empty_title')"
        :description="__('site_checkout.link_invalid.empty_description')"
    >
        <x-slot:actions>
            <x-ui.button :href="route('billing.checkout', ['lang' => app()->getLocale()])" icon="shopping-cart">{{ __('site_checkout.actions.new_order') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.empty-state>

    @include('billing.checkout.partials.help')
@endsection
