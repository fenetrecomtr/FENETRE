{{--
    Doğrulama bekleme ekranı. Oturumdaki doğrulanmamış hesap yeniden gönderir ya da çıkar; ziyaretçi adresini yazar
    (yanıt her adres için aynıdır). Veri: ortak hesap düzeni + $account (`CustomerAccount` ya da null), $captcha.
--}}
@extends('accounts.layout')

@section('intro', $account ? __('accounts.verify.intro_account', ['email' => $account->email]) : __('accounts.verify.intro_guest'))

@section('form')
    <x-ui.form :action="$urls->url('verify')" lock>
        @unless ($account)
            @include('accounts.partials.guard')

            <x-ui.field for="email" :label="__('accounts.fields.email')" :error="$errors->first('email')">
                <x-ui.input id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="254" :value="old('email')" required />
            </x-ui.field>
        @endunless

        <x-ui.button type="submit" full icon="envelope">{{ __('accounts.verify.resend') }}</x-ui.button>
    </x-ui.form>

    @if ($account)
        <x-ui.form :action="$urls->url('logout')" data-pwa-clear>
            <x-ui.button type="submit" variant="outline" full icon="arrow-right-start-on-rectangle">{{ __('accounts.logout.submit') }}</x-ui.button>
        </x-ui.form>
    @else
        <x-ui.text variant="small" class="ui-auth-foot">
            <x-ui.link :href="$urls->path('login')" hit>{{ __('accounts.forgot.back') }}</x-ui.link>
        </x-ui.text>
    @endif
@endsection
