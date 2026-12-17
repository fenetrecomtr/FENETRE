{{--
    Serbest sayfa: sayfa başlığı (giriş bloğu yoksa), blok akışı ve varsa alt sayfa kartları.
    Veri: $title, $summary, $hasEntryBlock, $body, $crumbs (çekirdek işleyici) + $children (alt sayfalar) + $scene (şablona bağlı başlık sahnesi ya da null).
--}}
@extends('site.layouts.app')

@section('content')
    @if ($hasEntryBlock)
        @include('site.content.partials.entry-crumbs')
    @endif

    @unless ($hasEntryBlock)
        <x-ui.page-header :title="$title" :description="$summary" :breadcrumbs="$crumbs">
            @if ($scene)
                <x-slot:media>
                    <x-ui.iso-scene :layout="$scene['layout']" :nodes="[
                        ['label' => __('site_sections_content.'.$scene['key'].'.n1', [], $context->locale), 'caption' => __('site_sections_content.'.$scene['key'].'.c1', [], $context->locale)],
                        ['label' => __('site_sections_content.'.$scene['key'].'.n2', [], $context->locale), 'caption' => __('site_sections_content.'.$scene['key'].'.c2', [], $context->locale)],
                        ['label' => __('site_sections_content.'.$scene['key'].'.n3', [], $context->locale), 'caption' => __('site_sections_content.'.$scene['key'].'.c3', [], $context->locale)],
                    ]" />
                </x-slot:media>
            @endif
        </x-ui.page-header>
    @endunless

    {!! $body !!}

    @include('site.content.partials.links', ['heading' => __('site_sections_content.subpages', [], $context->locale), 'links' => $children])
@endsection
