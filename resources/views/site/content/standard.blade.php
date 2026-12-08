{{--
    Serbest sayfa: sayfa başlığı (giriş bloğu yoksa), blok akışı ve varsa alt sayfa kartları.
    Veri: $title, $summary, $hasEntryBlock, $body, $crumbs (çekirdek işleyici) + $children (alt sayfalar).
--}}
@extends('site.layouts.app')

@section('content')
    @if ($hasEntryBlock)
        @include('site.content.partials.entry-crumbs')
    @endif

    @unless ($hasEntryBlock)
        <x-ui.page-header :title="$title" :description="$summary" :breadcrumbs="$crumbs" />
    @endunless

    {!! $body !!}

    @include('site.content.partials.links', ['heading' => __('site_sections_content.subpages', [], $context->locale), 'links' => $children])
@endsection
