{{-- Kayıt ekranı (yalnız müşteri hesabı). Veri: ortak hesap düzeni + $captcha. --}}
@extends('accounts.layout')

@section('intro', __('accounts.register.intro'))

@section('form')
    <x-ui.form :action="$urls->url('register')" lock>
        @include('accounts.partials.guard')

        <x-ui.field for="name" :label="__('accounts.fields.name')" :error="$errors->first('name')" required>
            <x-ui.input id="name" name="name" autocomplete="name" maxlength="120" :value="old('name')" required />
        </x-ui.field>

        <x-ui.field for="email" :label="__('accounts.fields.email')" :error="$errors->first('email')" required>
            <x-ui.input id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="254" :value="old('email')" required />
        </x-ui.field>

        <x-ui.field for="password" :label="__('accounts.fields.password')" :help="__('accounts.common.password_hint')" :error="$errors->first('password')" required>
            <x-ui.password-input id="password" name="password" autocomplete="new-password" required />
        </x-ui.field>

        <x-ui.field for="password_confirmation" :label="__('accounts.fields.password_confirmation')" required>
            <x-ui.password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" required />
        </x-ui.field>

        <x-ui.button type="submit" full :disabled="$captcha['closed']">{{ __('accounts.register.submit') }}</x-ui.button>
    </x-ui.form>

    <x-ui.text variant="small" tone="muted" class="ui-auth-foot">
        {{ __('accounts.register.have_account') }}
        <x-ui.link :href="$urls->path('login')" hit>{{ __('accounts.register.login') }}</x-ui.link>
    </x-ui.text>
@endsection
