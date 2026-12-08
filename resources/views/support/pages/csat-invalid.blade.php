{{-- Bilinmeyen ya da süresi dolmuş anket bağlantısı: jetonun var olup olmadığı sezdirilmez. Durum başlığı ve açıklaması sayfa başlığındadır (aynı metin ikinci kez basılmaz). --}}
@extends('support.layouts.app')

@section('content')
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" :breadcrumbs="$crumbs">
        <x-slot:meta>
            <x-ui.badge variant="warning" icon="exclamation-triangle">{{ __('site_support_status.support.csat.invalid.badge') }}</x-ui.badge>
        </x-slot:meta>
    </x-ui.page-header>

    <div class="ui-page-body">
        <div class="ui-actions">
            <x-ui.button :href="route('support.portal.home')" variant="outline" icon="arrow-left">{{ __('site_support_status.support.received.back') }}</x-ui.button>
        </div>
    </div>
@endsection
