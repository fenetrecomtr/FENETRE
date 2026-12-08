{{--
    Hizmet sayfası: üst hizmetin adı üst etiket olur; gövdeden sonra alt hizmetler ve aynı üst hizmetin diğer hizmetleri listelenir.
    Veri: $title, $summary, $hasEntryBlock, $body, $crumbs (çekirdek işleyici) + $parentTitle, $children, $related.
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

    @include('site.content.partials.links', ['heading' => __('site_sections_content.subservices', [], $context->locale), 'links' => $children])
    @include('site.content.partials.links', ['heading' => __('site_sections_content.related_services', [], $context->locale), 'links' => $related])
@endsection
