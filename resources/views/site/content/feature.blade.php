{{--
    Ürün özellik sayfası: ürün adı üst etiket olur; sayfa sonunda aynı ürünün diğer özellikleri listelenir.
    Veri: $title, $summary, $hasEntryBlock, $body, $crumbs (çekirdek işleyici) + $parentTitle, $related.
--}}
@extends('site.layouts.app')

@section('content')
    @if ($hasEntryBlock)
        @include('site.content.partials.entry-crumbs')
    @endif

    @unless ($hasEntryBlock)
        <x-ui.page-header :title="$title" :description="$summary" :eyebrow="$parentTitle" :breadcrumbs="$crumbs" />
    @endunless

    {!! $body !!}

    @include('site.content.partials.links', ['heading' => __('site_sections_content.related_features', [], $context->locale), 'links' => $related])
@endsection
