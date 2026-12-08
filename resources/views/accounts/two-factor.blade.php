{{-- Yönetici girişinin ikinci adımı. Veri: ortak hesap düzeni + $recoverable. --}}
@extends('accounts.layout')

@section('intro', __('accounts.two_factor.intro'))

@section('form')
    <x-ui.form :action="$urls->url('two-factor')" lock>
        <x-ui.field for="code" :label="__('accounts.fields.code')" :error="$errors->first('code')">
            <x-ui.input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" autofocus />
        </x-ui.field>

        @if ($recoverable)
            <x-ui.collapsible :open="$errors->has('recovery_code')">
                <x-slot:trigger>{{ __('accounts.two_factor.recovery_toggle') }}</x-slot:trigger>
                <x-ui.field for="recovery_code" :label="__('accounts.fields.recovery_code')" :help="__('accounts.two_factor.recovery_hint')" :error="$errors->first('recovery_code')">
                    <x-ui.input id="recovery_code" name="recovery_code" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="100" />
                </x-ui.field>
            </x-ui.collapsible>
        @endif

        <x-ui.button type="submit" full icon="shield-check">{{ __('accounts.two_factor.submit') }}</x-ui.button>
    </x-ui.form>

    <x-ui.text variant="small" class="ui-auth-foot">
        <x-ui.link :href="$urls->path('login')" hit>{{ __('accounts.two_factor.back') }}</x-ui.link>
    </x-ui.text>
@endsection
