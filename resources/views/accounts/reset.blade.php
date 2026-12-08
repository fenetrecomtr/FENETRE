{{-- Yeni parola ekranı (geçerli bağlantı). Veri: ortak hesap düzeni + $action (jetonlu form adresi), $email. --}}
@extends('accounts.layout')

@section('intro', __('accounts.reset.intro'))

@section('form')
    <x-ui.form :action="$action" lock>
        <x-ui.field for="email" :label="__('accounts.fields.email')" :error="$errors->first('email')">
            <x-ui.input id="email" name="email" type="email" autocomplete="username" :value="$email" readonly />
        </x-ui.field>

        <x-ui.field for="password" :label="__('accounts.fields.password')" :help="__('accounts.common.password_hint')" :error="$errors->first('password')" required>
            <x-ui.password-input id="password" name="password" autocomplete="new-password" required />
        </x-ui.field>

        <x-ui.field for="password_confirmation" :label="__('accounts.fields.password_confirmation')" required>
            <x-ui.password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" required />
        </x-ui.field>

        <x-ui.button type="submit" full>{{ __('accounts.reset.submit') }}</x-ui.button>
    </x-ui.form>
@endsection
