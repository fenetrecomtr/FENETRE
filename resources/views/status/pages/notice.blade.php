{{--
    Abonelik sonuç ve onay sayfaları (kişiye özel; önbelleğe girmez, dizinlenmez). `$action` doluysa sayfada imzalı adrese POST eden
    bir düğme vardır: onay ve çıkış yalnız bu düğmeyle yapılır, bağlantıyı açmak hiçbir şeyi değiştirmez.
    Değişkenler: $state (received|confirm|confirmed|unavailable|unsubscribe|unsubscribed|error), $action (imzalı adres|null).
--}}
@extends('status.layouts.app')

@section('content')
    {{-- Sonuç sayfasının tek başlığı ortak sayfa başlığıdır (H1). --}}
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" />

    <div class="ui-page-body">
        <div class="ui-measure">
            <div class="ui-actions">
                @if ($action)
                    <x-ui.form :csrf="false" layout="plain" :action="$action">
                        <x-ui.button type="submit" :icon="$state === 'confirm' ? 'check' : 'bell-slash'">{{ $pageTitle }}</x-ui.button>
                    </x-ui.form>
                @endif

                <x-ui.button :href="route('status.show', ['lang' => app()->getLocale()])" variant="outline" icon="arrow-left">{{ __('site_support_status.status.subscription.back') }}</x-ui.button>
            </div>
        </div>
    </div>
@endsection
