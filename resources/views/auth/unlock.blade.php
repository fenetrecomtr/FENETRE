{{--
    Hesap kilidi açma onay sayfası: e-postadaki imzalı bağlantıyla tek başına açılır. Uygulama CSS'ine (Vite) bağlı olmayan sistem yüzeyidir
    (`errors.layout` + `public/errors/errors.css`); düğme `x-sys.button`, form `x-ui.form`. Değişken: $action (imzalı onay adresi).
--}}
@extends('errors.layout')

@section('title', __('security.unlock.title'))

@section('content')
    <section class="sys-page">
        <h1>{{ __('security.unlock.title') }}</h1>
        <p>{{ __('security.unlock.description') }}</p>
        <x-ui.form layout="plain" :action="$action">
            <x-sys.button>{{ __('security.unlock.confirm') }}</x-sys.button>
        </x-ui.form>
    </section>
@endsection
