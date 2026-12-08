{{--
    Hata sayfası: tek giriş noktası. Durum görünümleri (403, 404, ... 5xx) yalnız `$status` verip bunu içerir.
    Görünüm modelini `ErrorPage` kurar: bağlama göre tam site düzeni (menüler, arama, ana bölümler) ya da sade düzen seçilir.
--}}
@php($error = app(\App\Site\Errors\ErrorPage::class)->describe($status))
@extends($error->layout, $error->layoutData)

@section('title', $error->title)

@if ($error->isSite())
    @push('head')
        @vite('resources/css/entries/site-system.css')
    @endpush
@endif

@section('content')
    @if ($error->isSite())
        @include('errors.partials.site', ['error' => $error])
    @else
        @include('errors.partials.page', ['status' => $error->status, 'title' => $error->title, 'message' => $error->message, 'reference' => $error->reference])
    @endif
@endsection
