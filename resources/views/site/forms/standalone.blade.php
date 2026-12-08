{{--
    Tek başına form sayfası: hatalı gönderimin döneceği içerik sayfası çözülemediğinde kullanılır; dizinlenmez.
    Veri: $assets (stil/betik bağlantıları), $title, $form (`FormPresenter::make()` çıktısı).
--}}
@extends('site.layouts.app')

@section('content')
    {!! $assets !!}

    <x-ui.page-header :title="$title" />

    @include('site.forms.section', ['assets' => '', 'title' => '', 'intro' => '', 'form' => $form])
@endsection
