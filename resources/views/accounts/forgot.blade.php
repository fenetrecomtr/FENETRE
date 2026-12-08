{{-- "Parolamı unuttum" ekranı. Veri: ortak hesap düzeni + $captcha. --}}
@extends('accounts.layout')

@section('intro', __('accounts.forgot.intro'))

@section('form')
    <x-ui.form :action="$urls->url('forgot')" lock>
        @include('accounts.partials.guard')

        <x-ui.field for="email" :label="__('accounts.fields.email')" :error="$errors->first('email')">
            <x-ui.input id="email" name="email" type="email" inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="254" :value="old('email')" required />
        </x-ui.field>

        <x-ui.button type="submit" full :disabled="$captcha['closed']">{{ __('accounts.forgot.submit') }}</x-ui.button>
    </x-ui.form>

    <x-ui.text variant="small" class="ui-auth-foot">
        <x-ui.link :href="$urls->path('login')" hit>{{ __('accounts.forgot.back') }}</x-ui.link>
    </x-ui.text>
@endsection
