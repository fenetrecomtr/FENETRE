{{-- Geçersiz ya da süresi dolmuş e-posta bağlantısı. Veri: ortak hesap düzeni + $message, $actionLabel, $actionUrl. --}}
@extends('accounts.layout')

@section('form')
    <x-ui.alert variant="warning">{{ $message }}</x-ui.alert>
    <x-ui.button :href="$actionUrl" full icon="envelope">{{ $actionLabel }}</x-ui.button>
    <x-ui.text variant="small" class="ui-auth-foot">
        <x-ui.link :href="$urls->path('login')" hit>{{ __('accounts.forgot.back') }}</x-ui.link>
    </x-ui.text>
@endsection
