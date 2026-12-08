{{--
    Stil rehberi ortak düzeni (yalnız geliştirme ortamı). Üst çubuk = rehber menüsü, sol/sağ = sayfa içindekiler.
    Çocuk sayfalar `@section('title')` ve `@section('page')` doldurur; içindekiler sayfadaki örneklerden (başlıklar `groups.<sayfa>` çevirisinden) otomatik çıkar.
    Dil `?lang=` ile seçilir ve menü bağlantılarında korunur.
--}}
@extends('ds.layouts.app', ['robots' => 'noindex, nofollow', 'bodyClass' => 'sg-body', 'description' => $use ?? null])

@use('App\Support\DesignSystem\Catalog\SpecimenLibrary')
@use('App\Support\DesignSystem\ComponentManifest')
@use('App\Support\Lang\Locales')

@php
    // `$langQuery` denetleyiciden gelir: seçili dil menü bağlantılarında korunur (rehber oturumsuz olduğundan dil adreste yaşar).
    // Sıra: en çok aranan iki sayfa (bileşenler, kurallar) önce gelir; dar üst çubukta "Daha Fazla" menüsüne taşan örnek sayfalarıdır.
    $navItems = [];

    foreach (['components' => 'ds_catalog.components.title', 'guidelines' => 'ds_catalog.guidelines.title'] as $slug => $titleKey) {
        $navItems[] = ['label' => __($titleKey), 'href' => route('design-system.'.$slug, $langQuery), 'active' => $page === $slug];
    }

    foreach ($pages as $slug => $titleKey) {
        $navItems[] = ['label' => __($titleKey), 'href' => route('design-system.show', ['page' => $slug, ...$langQuery]), 'active' => $page === $slug];
    }

    $isSpecimenPage = array_key_exists((string) $page, $pages);

    $localeItems = collect(Locales::supported())->map(fn (string $name, string $code): array => [
        'locale' => $code,
        'label' => $name,
        'href' => request()->fullUrlWithQuery(['lang' => $code]),
        'current' => app()->getLocale() === $code,
    ])->values()->all();

    // İçindekiler: örnek sayfasında sayfadaki örnek sırası (başlıklar çeviriden); diğer sayfalar kendi `$toc` listesini verir.
    $tocItems = $isSpecimenPage
        ? array_map(fn (string $id): array => ['id' => $id, 'label' => __('ds_styleguide.groups.'.$page.'.'.$id), 'level' => 2], array_keys(app(SpecimenLibrary::class)->page($page)))
        : ($toc ?? []);
@endphp

@section('header')
    <x-ui.header :items="$navItems" :home="route('design-system.index', $langQuery)" :brand-label="__('ds_styleguide.title')" :label="__('ds_styleguide.nav_label')">
        <x-slot:brand>
            <x-ui.icon name="swatch" />
            <span class="sg-brand">{{ __('ds_styleguide.title') }}</span>
        </x-slot:brand>
        <x-slot:actions>
            <x-ui.language-switcher :items="$localeItems" />
        </x-slot:actions>
        <x-slot:mobile>
            <x-ui.language-switcher variant="list" :items="$localeItems" />
        </x-slot:mobile>
    </x-ui.header>
@endsection

@section('content')
    <div class="sg-shell" @if (count($tocItems) === 0) data-toc="false" @endif>
        <div class="sg-main">
            @if ($isSpecimenPage)
                <x-ui.page-header
                    :title="__($pages[$page])"
                    :description="__('ds_styleguide.leads.'.$page)"
                    :eyebrow="__('ds_styleguide.subtitle')"
                    :breadcrumbs="[
                        ['label' => __('ds_styleguide.title'), 'href' => route('design-system.index', $langQuery)],
                        ['label' => __($pages[$page])],
                    ]"
                />
                <x-ui.styleguide.toc-inline :items="$tocItems" />
            @endif

            <div class="sg-page">
                @yield('page')
            </div>
        </div>

        @if (count($tocItems) > 0)
            <aside class="sg-aside">
                <x-ui.table-of-contents :items="$tocItems" :title="__('ds_styleguide.on_this_page')" variant="rail" sticky />
            </aside>
        @endif
    </div>
@endsection

@push('head')
    @vite('resources/css/entries/ds-styleguide.css')
@endpush

@section('footer')
    <x-ui.footer :copyright="__('ds_styleguide.dev_notice').' · '.__('ds_catalog.page.version', ['version' => ComponentManifest::VERSION]).' · '.__('ds_catalog.page.audited', ['date' => ComponentManifest::AUDITED_ON])" />
@endsection

@push('scripts')
    <x-ui.toaster />
    @vite('resources/js/entries/ds-styleguide.js')
@endpush
