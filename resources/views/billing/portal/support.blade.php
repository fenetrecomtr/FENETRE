{{--
    Destek: müşterinin kendi talepleri (numara, konu, durum, son hareket) ve yeni talep düğmesi. Öncelik, kuyruk ve SLA müşteriye
    gösterilmez. Veri: $customer, $account, $pages (`CustomerTickets::page()` sayfalayıcısı; satır: id, number, subject, status, updated, iso, href).
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.support.title')" :description="__('site_customer_area.support.intro')" :breadcrumbs="$crumbs">
        <x-slot:actions>
            <x-ui.button :href="$areaUrls->url('support-new')" size="sm" icon="plus">{{ __('site_customer_area.support.new') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="ui-page-body">
        @include('billing.portal.partials.flash')

        @if ($pages->total() === 0)
            <x-ui.empty-state variant="dashed" as="h2" icon="lifebuoy" :title="__('site_customer_area.support.empty_title')" :description="__('site_customer_area.support.empty_text')" />
        @else
            <x-ui.table responsive="stack" :label="__('site_customer_area.support.table')">
                <x-ui.table.header>
                    <x-ui.table.row>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.number') }}</x-ui.table.head>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.subject') }}</x-ui.table.head>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.status') }}</x-ui.table.head>
                        <x-ui.table.head>{{ __('site_support_status.support.tickets.columns.updated') }}</x-ui.table.head>
                    </x-ui.table.row>
                </x-ui.table.header>
                <x-ui.table.body>
                    @foreach ($pages->items() as $ticket)
                        <x-ui.table.row>
                            <x-ui.table.cell header :label="__('site_support_status.support.tickets.columns.number')">{{ $ticket['number'] }}</x-ui.table.cell>
                            <x-ui.table.cell :label="__('site_support_status.support.tickets.columns.subject')">
                                <x-ui.link :href="$ticket['href']">{{ $ticket['subject'] }}</x-ui.link>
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
            <x-ui.pagination :paginator="$pages" />
        @endif
    </div>
@endsection
