{{--
    Destek merkezi ana sayfası: talep formu (konu yazılırken bilgi bankası önerisi) ve yanındaki "Taleplerimi bul",
    durum sayfası ve doğrudan iletişim kartları. Formlar Livewire bileşenidir; sayfanın metni JS'siz de tam gelir.
    Veri: $statusUrl (durum sayfası açıksa adres), $contact {email, phone, phoneHref}.
--}}
@extends('support.layouts.app')

@section('content')
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        <div class="ui-split">
            <div class="ui-split-main ui-stack">
                <livewire:support.ticket-form />
            </div>

            <aside class="ui-split-aside ui-stack" aria-label="{{ __('site_support_status.support.home.lookup.title') }}">
                <livewire:support.lookup-form />

                @if ($statusUrl)
                    <x-ui.card variant="outline">
                        <x-ui.card.header>
                            <x-ui.card.title as="h2">{{ __('site_support_status.support.home.status.title') }}</x-ui.card.title>
                            <x-ui.card.description>{{ __('site_support_status.support.home.status.description') }}</x-ui.card.description>
                        </x-ui.card.header>
                        <x-ui.card.footer>
                            <x-ui.button :href="$statusUrl" variant="outline" size="sm" icon="signal">{{ __('site_support_status.support.home.status.open') }}</x-ui.button>
                        </x-ui.card.footer>
                    </x-ui.card>
                @endif

                @if ($contact['email'] || $contact['phone'])
                    <x-ui.card variant="muted">
                        <x-ui.card.header>
                            <x-ui.card.title as="h2">{{ __('site_support_status.support.home.contact.title') }}</x-ui.card.title>
                            <x-ui.card.description>{{ __('site_support_status.support.home.contact.description') }}</x-ui.card.description>
                        </x-ui.card.header>
                        <x-ui.card.content>
                            <x-ui.contact-list variant="compact">
                                @if ($contact['email'])
                                    <x-ui.contact-list.item icon="envelope" :label="__('site_chrome.contact.email')">
                                        <x-ui.link :href="'mailto:'.$contact['email']">{{ $contact['email'] }}</x-ui.link>
                                    </x-ui.contact-list.item>
                                @endif
                                @if ($contact['phone'])
                                    <x-ui.contact-list.item icon="phone" :label="__('site_chrome.contact.phone')">
                                        <x-ui.link :href="$contact['phoneHref']">{{ $contact['phone'] }}</x-ui.link>
                                    </x-ui.contact-list.item>
                                @endif
                            </x-ui.contact-list>
                        </x-ui.card.content>
                    </x-ui.card>
                @endif
            </aside>
        </div>
    </div>
@endsection
