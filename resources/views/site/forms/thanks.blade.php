{{--
    Teşekkür sayfası: gönderim sonrası 303 ile gelinir; dizinlenmez, herkese aynıdır.
    Veri: $title, $text, $cta {label, href}.
--}}
@extends('site.layouts.app')

@section('content')
    <x-ui.page-header :title="$title" :description="$text">
        <x-slot:actions>
            <x-ui.button :href="$cta['href']" variant="outline" icon="arrow-left">{{ $cta['label'] }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
@endsection
