{{--
    SSS sayfası: sayfa başlığı + site aramasına giden arama kutusu, gruplara atlayan çapa listesi, her grup için bir
    bölüm (`#faq-{grup anahtarı}`) ve sayfaya eklenmiş bloklar. JavaScript yokken arama kutusu site aramasına gider; JavaScript varken
    (`faqSearch`) yazdıkça sorular canlı süzülür, sonuç sayısı bildirilir, sonuç yoksa boş durum görünür.
    Veri: $title, $summary, $hasEntryBlock, $body, $crumbs (çekirdek işleyici) + $groups (key, name, items), $searchUrl.
--}}
@extends('site.layouts.app')

@section('content')
    @if ($hasEntryBlock)
        @include('site.content.partials.entry-crumbs')
        {!! $body !!}
    @else
        <x-ui.page-header :title="$title" :description="$summary" :breadcrumbs="$crumbs">
            <x-slot:media>
                <x-ui.iso-scene layout="dialog" :nodes="[
                    ['label' => __('site_sections_content.faq_scene.q1', [], $context->locale), 'caption' => __('site_sections_content.faq_scene.a1', [], $context->locale)],
                    ['label' => __('site_sections_content.faq_scene.q2', [], $context->locale), 'caption' => __('site_sections_content.faq_scene.a2', [], $context->locale)],
                    ['label' => __('site_sections_content.faq_scene.q3', [], $context->locale), 'caption' => __('site_sections_content.faq_scene.a3', [], $context->locale)],
                ]" />
            </x-slot:media>
            @if ($searchUrl)
                <x-slot:actions>
                    <x-ui.form method="get" layout="plain" role="search" :action="$searchUrl" class="ui-faq-search" x-data="faqSearch">
                        <x-ui.input-group>
                            <x-slot:prefix><x-ui.icon name="magnifying-glass" size="sm" /></x-slot:prefix>
                            <x-ui.input type="search" name="q" enterkeyhint="search" autocomplete="off" :aria-label="__('site_sections_content.faq_search', [], $context->locale)" :placeholder="__('site_sections_content.faq_search', [], $context->locale)" />
                            <x-slot:suffix><x-ui.button type="submit" size="sm" variant="ghost">{{ __('ds.search', [], $context->locale) }}</x-ui.button></x-slot:suffix>
                        </x-ui.input-group>
                        <x-ui.text variant="caption" tone="muted" role="status" aria-live="polite" hidden data-faq-status
                            :data-none="__('site_sections_content.faq_results_none', [], $context->locale)"
                            :data-one="__('site_sections_content.faq_results_one', [], $context->locale)"
                            :data-many="__('site_sections_content.faq_results_many', [], $context->locale)" />
                    </x-ui.form>
                </x-slot:actions>
            @endif
        </x-ui.page-header>
    @endif

    @if (count($groups) > 1)
        <nav class="ui-container ui-faq-index" aria-label="{{ __('site_sections_content.faq_groups', [], $context->locale) }}">
            <ul class="ui-faq-index-list">
                @foreach ($groups as $group)
                    <li><x-ui.chip :href="'#faq-'.$group['key']" size="md">{{ $group['name'] }}</x-ui.chip></li>
                @endforeach
            </ul>
        </nav>
    @endif

    @forelse ($groups as $group)
        @include('site.sections.content.faq', [
            'uid' => 'faq-'.$group['key'],
            'title' => $group['name'],
            'intro' => $group['description'],
            'actions' => $group['action'] === null ? [] : [$group['action']],
            'items' => $group['items'],
            'headingTag' => 'h2',
            'framed' => true,
        ])
    @empty
        <div class="ui-container ui-faq-empty">
            <x-ui.empty-state variant="dashed" icon="question-mark-circle" as="h2" :title="__('site_sections_content.faq_empty_title', [], $context->locale)" :description="__('site_sections_content.faq_empty_text', [], $context->locale)" />
        </div>
    @endforelse

    @if ($searchUrl)
        <div class="ui-container ui-faq-empty" hidden data-faq-empty>
            <x-ui.empty-state recipe="no-results" as="p"
                :title="__('site_sections_content.faq_no_results_title', [], $context->locale)"
                :description="__('site_sections_content.faq_no_results_text', [], $context->locale)" />
        </div>
    @endif

    @unless ($hasEntryBlock)
        {!! $body !!}
    @endunless
@endsection
