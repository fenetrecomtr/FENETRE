{{--
    Hesap ekranlarının sayfa düzeni: site üst barı ve alt bilgisi yerine odaklı iki sütun (`x-ui.auth-layout`).
    Veri (`AccountPageRenderer`): $chrome (marka, dil listesi, yasal bağlantılar; panel verisi), $title, $urls (`AccountUrls`),
    $showcase (görsel panelde gösterilen modül adları). Çocuk görünümler `intro` değişkeni ve `@section('form')` verir.
--}}
@extends('ds.layouts.app', ['frame' => false])

@push('head')
    @vite(['resources/css/entries/accounts.css'])
@endpush

@section('content')
    <x-ui.auth-layout :brand="$chrome['brand']" :languages="$chrome['languages']" :legal="$chrome['footer']['legal']">
        <header class="ui-auth-head">
            <x-ui.heading level="1" size="xl">{{ $title }}</x-ui.heading>
            @hasSection('intro')
                <x-ui.text tone="muted">@yield('intro')</x-ui.text>
            @endif
        </header>

        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        <x-ui.error-summary :errors="$errors" :fields="['name' => 'name', 'email' => 'email', 'password' => 'password', 'code' => 'code', 'recovery_code' => 'recovery_code']" />

        @yield('form')

        <x-slot:visual>
            <x-ui.auth-visual :name="$chrome['brand']['name']" :title="__('accounts.visual.title')" :text="$chrome['footer']['description'] ?: __('accounts.visual.text')" :modules="$showcase" />
        </x-slot:visual>
    </x-ui.auth-layout>
@endsection
