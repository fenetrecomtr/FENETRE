{{--
    Genel sayfa: giriş (hero) bloğu yoksa sayfa başlığı, ardından blok akışı.
    Veri: $title, $summary, $hasEntryBlock (ilk blok sayfanın H1'ini üretiyor mu), $body (çizilmiş bloklar), $crumbs.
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
@endsection
