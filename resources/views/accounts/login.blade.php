{{-- Giriş ekranı (yönetici ve müşteri). Veri: ortak hesap düzeni + $captcha. --}}
@extends('accounts.layout')

@section('intro', __('accounts.login.intro'))

@section('form')
    <x-ui.form :action="$urls->url('login')" lock>
        @include('accounts.partials.guard')

        <x-ui.field for="email" :label="__('accounts.fields.email')" :error="$errors->first('email')">
            <x-ui.input id="email" name="email" type="email" inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="254" :value="old('email')" required />
        </x-ui.field>

        <x-ui.field for="password" :label="__('accounts.fields.password')" :error="$errors->first('password')">
            <x-slot:labelAction>
                <x-ui.link :href="$urls->path('forgot')" hit>{{ __('accounts.login.forgot') }}</x-ui.link>
            </x-slot:labelAction>
            <x-ui.password-input id="password" name="password" autocomplete="current-password" required />
        </x-ui.field>

        <x-ui.checkbox name="remember" value="1" :label="__('accounts.fields.remember')" :checked="(bool) old('remember')" />

        <x-ui.button type="submit" full>{{ __('accounts.login.submit') }}</x-ui.button>
    </x-ui.form>

    <x-ui.text variant="small" tone="muted" class="ui-auth-foot">
        {{ __('accounts.login.no_account') }}
        <x-ui.link :href="$urls->path('register')" hit>{{ __('accounts.login.register') }}</x-ui.link>
    </x-ui.text>
@endsection
