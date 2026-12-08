{{--
    Yasal sayfa: üstte güncelleme tarihi ve yazdır düğmesi, solda metin, sağda içindekiler (dar ekranda metnin üstünde
    açılır liste). Yerleşim blog yazısıyla aynıdır (`ui-split` + tek `ui.table-of-contents`). Yazdırırken menü, alt bilgi ve
    içindekiler gizlenir (bkz. sections-b.css "Yasal sayfa").
    Veri: $title, $summary, $hasEntryBlock, $body, $crumbs (çekirdek işleyici) + $outline (içindekiler), $updatedAt (iso, label).
    Metin blokları gömülü kipte çizilir: kendi kabını ve içindekilerini basmaz, başlık kimliklerini `$outline`a yazar.
--}}
@extends('site.layouts.app')

@section('content')
    @if ($hasEntryBlock)
        @include('site.content.partials.entry-crumbs')
    @endif

    @unless ($hasEntryBlock)
        <x-ui.page-header :title="$title" :description="$summary" :breadcrumbs="$crumbs" class="ui-legal-heading">
            <x-slot:meta>
                @if ($updatedAt)
                    <span>
                        {{ __('site_sections_content.legal_updated', [], $context->locale) }}
                        <time datetime="{{ $updatedAt['iso'] }}">{{ $updatedAt['label'] }}</time>
                    </span>
                @endif
                {{-- Yazdır düğmesi JavaScript gerektirir: JS yokken gizli kalır (`printTrigger`, ds/content.js). --}}
                <x-ui.button variant="ghost" size="sm" icon="printer" class="ui-legal-print" hidden x-data="printTrigger" x-on:click="print">
                    {{ __('site_sections_content.print', [], $context->locale) }}
                </x-ui.button>
            </x-slot:meta>
        </x-ui.page-header>
    @endunless

    <div class="ui-container ui-split ui-legal" data-aside="sm" data-stretch data-toc="{{ count($outline) > 0 ? 'true' : 'false' }}">
        @if (count($outline) > 0)
            <aside class="ui-split-aside">
                <x-ui.table-of-contents :items="$outline" collapsible sticky variant="rail" />
            </aside>
        @endif

        <article class="ui-split-main ui-legal-body">{!! $body !!}</article>
    </div>
@endsection
