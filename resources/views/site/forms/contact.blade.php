{{--
    İletişim sayfası: giriş (hero) bloğu yoksa sayfa başlığı; giriş bloğu tam genişlikte. Altında dengeli iki sütun (`ui-split` `data-balanced`, lg ve üstü):
    ayarlardaki iletişim bilgileri kartı solda, panelde yazılan blok akışı (iletişim formu dahil) sağda; dar ekranda alt alta (bilgiler üstte).
    Veri: $assets (stil/betik bağlantıları), $title, $summary, $hasEntryBlock, $lead, $flow, $crumbs; $contact (`BrandContact::forLocale`);
          $defaultForm (sayfada form bloğu yoksa).
    Harita ve "şu an açık" rozeti yoktur: sayfa önbelleklidir, an'a bağlı bilgi bayatlar.
--}}
@extends('site.layouts.app')

@section('content')
    {!! $assets !!}

    @unless ($hasEntryBlock)
        <x-ui.page-header :title="$title" :description="$summary" :eyebrow="__('site_sections_content.contact_eyebrow')" :eyebrow-note="__('site_sections_content.contact_note')" :breadcrumbs="$crumbs">
            <x-slot:media>
                <x-ui.iso-scene layout="flow" :nodes="[
                    ['icon' => 'mail', 'label' => __('site_sections_content.contact_scene.n1'), 'caption' => __('site_sections_content.contact_scene.c1')],
                    ['icon' => 'chat', 'label' => __('site_sections_content.contact_scene.n2'), 'caption' => __('site_sections_content.contact_scene.c2')],
                    ['icon' => 'calendar', 'label' => __('site_sections_content.contact_scene.n3'), 'caption' => __('site_sections_content.contact_scene.c3')],
                ]" />
            </x-slot:media>
        </x-ui.page-header>
    @endunless

    {!! $lead !!}

    {{-- Dengeli iki sütun: solda iletişim bilgileri, sağda form (dar ekranda bilgiler üstte). Okuma ve sekme sırası görsel sıradır. --}}
    <div @class(['ui-contact-layout', 'ui-container ui-split' => ! $contact['isEmpty']]) @unless ($contact['isEmpty']) data-balanced @endunless>
        @unless ($contact['isEmpty'])
            <aside class="ui-split-aside" aria-labelledby="site-contact-details-title">
                @include('site.forms.details', ['contact' => $contact])
            </aside>
        @endunless

        <div class="ui-split-main">
            {!! $flow !!}

            @if ($defaultForm)
                @include('site.forms.section', ['assets' => '', 'title' => '', 'intro' => '', 'form' => $defaultForm])
            @endif
        </div>
    </div>
@endsection
