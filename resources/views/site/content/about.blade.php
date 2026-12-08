{{--
    Hakkımızda sayfası: sayfa başlığı (giriş bloğu yoksa), blok akışı, panelde tanımlı şirket bilgileri ve en sonda kapanış
    çağrısı (akışın son bloğu çağrı bandıysa şirket bilgileri ondan önce gelir; sayfa çağrıyla biter).
    Veri: $title, $summary, $hasEntryBlock, $beforeClosing, $closing, $crumbs (çekirdek işleyici) + $entityRows (künye satırları).
--}}
@extends('site.layouts.app')

@section('content')
    @if ($hasEntryBlock)
        @include('site.content.partials.entry-crumbs')
    @endif

    @unless ($hasEntryBlock)
        <x-ui.page-header :title="$title" :description="$summary" :eyebrow="__('site_sections_content.about_eyebrow', [], $context->locale)" :eyebrow-note="__('site_sections_content.about_note', [], $context->locale)" :breadcrumbs="$crumbs">
            <x-slot:media>
                <x-ui.iso-scene :core="__('site_sections_content.about_scene.core', [], $context->locale)" :nodes="[
                    ['label' => __('site_sections_content.about_scene.n1', [], $context->locale), 'caption' => __('site_sections_content.about_scene.c1', [], $context->locale)],
                    ['label' => __('site_sections_content.about_scene.n2', [], $context->locale), 'caption' => __('site_sections_content.about_scene.c2', [], $context->locale)],
                    ['label' => __('site_sections_content.about_scene.n3', [], $context->locale), 'caption' => __('site_sections_content.about_scene.c3', [], $context->locale)],
                ]" />
            </x-slot:media>
        </x-ui.page-header>
    @endunless

    {!! $beforeClosing !!}

    @if (count($entityRows) > 0)
        <section class="ui-container ui-content-entity" aria-labelledby="about-entity-title">
            <x-ui.heading id="about-entity-title" level="2" class="ui-content-links-title">{{ __('site_sections_content.about_entity', [], $context->locale) }}</x-ui.heading>
            <x-ui.description-list variant="divided">
                @foreach ($entityRows as $row)
                    <x-ui.description-list.item :term="$row['label']">
                        @if ($row['href'])
                            <x-ui.link :href="$row['href']" variant="plain">{{ $row['value'] }}</x-ui.link>
                        @else
                            {{ $row['value'] }}
                        @endif
                    </x-ui.description-list.item>
                @endforeach
            </x-ui.description-list>
        </section>
    @endif

    {!! $closing !!}
@endsection
