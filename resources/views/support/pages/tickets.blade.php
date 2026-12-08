{{--
    Taleplerim: e-postadaki sorgulama bağlantısıyla gelen, o adresin son talepleri.
    Müşteriye yalnız numara, konu, müşteri dilindeki durum ve son hareket gösterilir (öncelik, kuyruk, SLA yok).
    Veri: $tickets (satır dizisi: number, subject, status {label, variant, icon}, updated, iso, url).
--}}
@extends('support.layouts.app')

@section('content')
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" :breadcrumbs="$crumbs">
        <x-slot:actions>
            <x-ui.button :href="route('support.portal.home')" variant="outline" size="sm" icon="plus">{{ __('site_support_status.support.tickets.new') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="ui-page-body">
        @if ($tickets === [])
            <x-ui.empty-state variant="dashed" icon="inbox" :title="__('site_support_status.support.tickets.empty.title')" :description="__('site_support_status.support.tickets.empty.description')" as="h2" />
        @else
            <x-ui.table :label="$pageTitle" responsive="stack">
                <x-ui.table.caption sr-only>{{ $pageTitle }}</x-ui.table.caption>
                <x-ui.table.header>
                    <x-ui.table.row>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.number') }}</x-ui.table.head>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.subject') }}</x-ui.table.head>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.status') }}</x-ui.table.head>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.updated') }}</x-ui.table.head>
                    </x-ui.table.row>
                </x-ui.table.header>
                <x-ui.table.body>
                    @foreach ($tickets as $ticket)
                        <x-ui.table.row>
                            <x-ui.table.cell :label="__('site_support_status.support.tickets.columns.number')">{{ $ticket['number'] }}</x-ui.table.cell>
                            <x-ui.table.cell :label="__('site_support_status.support.tickets.columns.subject')">
                                <x-ui.link :href="$ticket['url']">{{ $ticket['subject'] }}</x-ui.link>
                            </x-ui.table.cell>
                            <x-ui.table.cell :label="__('site_support_status.support.tickets.columns.status')">
                                <x-ui.badge :variant="$ticket['status']['variant']" :icon="$ticket['status']['icon']">{{ $ticket['status']['label'] }}</x-ui.badge>
                            </x-ui.table.cell>
                            <x-ui.table.cell :label="__('site_support_status.support.tickets.columns.updated')">
                                <time datetime="{{ $ticket['iso'] }}">{{ $ticket['updated'] }}</time>
                            </x-ui.table.cell>
                        </x-ui.table.row>
                    @endforeach
                </x-ui.table.body>
            </x-ui.table>
        @endif
    </div>
@endsection
