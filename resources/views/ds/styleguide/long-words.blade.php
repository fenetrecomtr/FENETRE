{{--
    Tarayıcı testlerinin uzun sözcük sayfası: dilin en uzun bileşik sözcükleri başlık, düğme, rozet, sekme, kart, tablo, gezinme ve
    form etiketlerine konur; 320 pikselde sayfa yatay taşmamalıdır.
--}}
@extends('ds.layouts.app', ['robots' => 'noindex, nofollow', 'bodyClass' => 'sg-body'])

@section('title', __('ds_catalog.longwords.title'))

@php
    $word = __('ds_catalog.longwords.word');
    $second = __('ds_catalog.longwords.second');
@endphp

@section('content')
    <div class="ui-container ui-page-body ui-stack" data-sg-long-words>
        <x-ui.breadcrumb :items="[['label' => $second, 'href' => '#main'], ['label' => $word]]" />
        <x-ui.page-header :title="$word" :description="$second.' '.$word" :eyebrow="$second" />
        <div class="ui-actions">
            <x-ui.button>{{ $word }}</x-ui.button>
            <x-ui.button variant="outline" icon="plus">{{ $second }}</x-ui.button>
            <x-ui.badge variant="soft">{{ $word }}</x-ui.badge>
            <x-ui.chip>{{ $word }}</x-ui.chip>
        </div>
        <x-ui.alert variant="warning" :title="$word">{{ $second }}</x-ui.alert>
        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title>{{ $word }}</x-ui.card.title>
                <x-ui.card.description>{{ $second }}</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.footer><x-ui.button size="sm">{{ $word }}</x-ui.button></x-ui.card.footer>
        </x-ui.card>
        <x-ui.tabs name="sg-long">
            <x-ui.tabs.list :label="$second">
                <x-ui.tabs.trigger tab="a">{{ $word }}</x-ui.tabs.trigger>
                <x-ui.tabs.trigger tab="b">{{ $second }}</x-ui.tabs.trigger>
            </x-ui.tabs.list>
            <x-ui.tabs.panel tab="a">{{ $word }}</x-ui.tabs.panel>
            <x-ui.tabs.panel tab="b">{{ $second }}</x-ui.tabs.panel>
        </x-ui.tabs>
        <x-ui.description-list variant="divided">
            <x-ui.description-list.item :term="$word">{{ $second }}</x-ui.description-list.item>
        </x-ui.description-list>
        <x-ui.table responsive="stack">
            <x-ui.table.header><x-ui.table.row><x-ui.table.head>{{ $word }}</x-ui.table.head></x-ui.table.row></x-ui.table.header>
            <x-ui.table.body><x-ui.table.row><x-ui.table.cell :label="$word">{{ $second }}</x-ui.table.cell></x-ui.table.row></x-ui.table.body>
        </x-ui.table>
        <x-ui.field for="sg-long-input" :label="$word" :help="$second">
            <x-ui.input id="sg-long-input" />
        </x-ui.field>
        <x-ui.checkbox id="sg-long-check" :label="$word" :description="$second" />
        <x-ui.accordion><x-ui.accordion.item :title="$word">{{ $second }}</x-ui.accordion.item></x-ui.accordion>
        <x-ui.stat :label="$word" value="42" :description="$second" />

        {{-- Katmanlar: pencere başlığı, uyarı bildirimi ve menü öğesi uzun sözcükte sarar, kırpılmaz. --}}
        <x-ui.overlay-trigger for="sg-long-dialog" variant="outline">{{ $word }}</x-ui.overlay-trigger>
        <x-ui.dialog id="sg-long-dialog" size="sm" :title="$word" :description="$second.' '.$word" />
        <x-ui.button variant="outline" hidden data-sg-toast="warning" data-title="{{ $word }}" data-description="{{ $word }}">{{ $second }}</x-ui.button>
        <x-ui.dropdown-menu id="sg-long-menu" variant="outline">
            <x-slot:trigger>{{ $second }}</x-slot:trigger>
            <x-ui.dropdown-item href="#main">{{ $word }}</x-ui.dropdown-item>
        </x-ui.dropdown-menu>
    </div>
@endsection
