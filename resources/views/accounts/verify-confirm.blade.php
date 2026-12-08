{{-- E-postadaki doğrulama bağlantısının onayı. Veri: ortak hesap düzeni + $action (imzalı adres), $email, $needsPassword. --}}
@extends('accounts.layout')

@section('intro', __('accounts.verify.confirm_intro', ['email' => $email]))

@section('form')
    <x-ui.form :action="$action" lock>
        @if ($needsPassword)
            <x-ui.input type="email" name="username" autocomplete="username" :value="$email" readonly :aria-label="__('accounts.fields.email')" />

            <x-ui.field for="password" :label="__('accounts.fields.password')" :error="$errors->first('password')">
                <x-ui.password-input id="password" name="password" autocomplete="current-password" required />
            </x-ui.field>
        @endif

        <x-ui.button type="submit" full icon="check">{{ __('accounts.verify.confirm_submit') }}</x-ui.button>
    </x-ui.form>

    <x-ui.text variant="small" class="ui-auth-foot">
        <x-ui.link :href="$urls->path('forgot')" hit>{{ __('accounts.login.forgot') }}</x-ui.link>
    </x-ui.text>
@endsection
