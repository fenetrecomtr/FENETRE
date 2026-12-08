{{-- Tek kullanım parçacığının kendi sayfası: katalog çerçevesi olmadan, ürün düzeninde. Gövde `ds/snippets` dosyasının çıktısıdır. --}}
@extends('ds.layouts.app', ['robots' => 'noindex, nofollow'])

@section('title', $title.' · '.__('ds_catalog.page.snippet'))

@section('content')
    @unless (str_contains($html, '<h1'))
        <h1 class="ui-sr-only">{{ $title }}</h1>
    @endunless

    <x-ui.breadcrumb
        class="ui-page-body"
        :items="[
            ['label' => __('ds_styleguide.title'), 'href' => route('design-system.index', $langQuery)],
            ['label' => __('ds_catalog.components.title'), 'href' => route('design-system.components', $langQuery)],
            ['label' => $title, 'href' => route('design-system.component', ['family' => $slug, ...$langQuery])],
        ]"
    />

    <div @class(['ui-page-body' => ! str_starts_with($family, 'section.') && $family !== 'app-shell']) data-sg-snippet="{{ $family }}">{!! $html !!}</div>

    <p class="ui-page-body"><x-ui.link :href="route('design-system.component', ['family' => $slug, ...$langQuery])" hit>{{ __('ds_catalog.page.open') }}</x-ui.link></p>
@endsection
