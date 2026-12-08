{{--
    Arama sonuç sayfası: JS'siz GET formu + sonuç grupları. Sayfa başlığı ve açıklaması panelden girilen arama sayfasındandır.
    Veri (`SearchPageBuilder`): $state (idle | too_short | empty | results), $query, $type, $action, $minChars, $status,
    $filters, $groups, $pagination; ayrıca $title, $summary, $crumbs ve sayfa kabuğu verisi ($chrome).
--}}
@extends('site.layouts.app')

@use('App\Site\Search\SiteSearch')

@push('head')
    @vite('resources/css/entries/site-search.css')
@endpush

@section('content')
    <x-ui.page-header :title="$title" :description="$summary" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        <x-ui.form method="get" layout="plain" :action="$action" role="search" class="ui-reading">
            <x-ui.input-group size="lg">
                <x-slot:prefix><x-ui.icon name="magnifying-glass" size="md" /></x-slot:prefix>
                <x-ui.input
                    type="search"
                    name="q"
                    size="lg"
                    :value="$query"
                    :placeholder="__('site_search.form.placeholder')"
                    :aria-label="__('site_search.form.label')"
                    :maxlength="SiteSearch::MAX_QUERY_LENGTH"
                    autocomplete="off"
                    autocapitalize="off"
                    spellcheck="false"
                    enterkeyhint="search"
                />
                <x-slot:suffix>
                    <x-ui.button type="submit" size="sm">{{ __('site_search.form.submit') }}</x-ui.button>
                </x-slot:suffix>
            </x-ui.input-group>
        </x-ui.form>

        {{-- Ekran okuyucu için sonuç durumu: sayfa yüklenince bir kez okunur. --}}
        <p class="ui-sr-only" role="status">{{ $status }}</p>

        @if ($state === 'results')
            <x-ui.chip-group :label="__('site_search.filters.label')">
                @foreach ($filters as $filter)
                    <x-ui.chip :href="$filter['href']" :current="$filter['current']">
                        {{ $filter['label'] }}
                        <span class="ui-chip-count">{{ $filter['count'] }}</span>
                    </x-ui.chip>
                @endforeach
            </x-ui.chip-group>

            @foreach ($groups as $group)
                <section class="ui-reading ui-stack" data-gap="xs" aria-labelledby="site-search-group-{{ $group['type'] }}">
                    <x-ui.section-head data-rule="bottom" data-rule-strong size="lg" action-align="center" :id="'site-search-group-'.$group['type']" :title="$group['label']">
                        @if ($group['moreHref'])
                            <x-slot:action>
                                <x-ui.link :href="$group['moreHref']" hit>
                                    {{ __('site_search.results.show_all', ['count' => $group['total']]) }}
                                </x-ui.link>
                            </x-slot:action>
                        @endif
                    </x-ui.section-head>

                    <ol>
                        @foreach ($group['hits'] as $hit)
                            <li class="ui-stack site-search-result" data-gap="xs" data-rule="bottom">
                                <x-ui.heading level="3" size="lg"><x-ui.link variant="plain" class="ui-title-link" :href="$hit->url">{{ $hit->titleHtml }}</x-ui.link></x-ui.heading>
                                @if ($hit->trail !== null)
                                    <x-ui.text variant="caption" class="site-search-trail">{{ $hit->trail }}</x-ui.text>
                                @endif
                                @if ($hit->excerptHtml->toHtml() !== '')
                                    <x-ui.text tone="muted" class="site-search-excerpt">{{ $hit->excerptHtml }}</x-ui.text>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endforeach

            @if ($pagination)
                <x-ui.pagination
                    :current="$pagination['current']"
                    :last="$pagination['last']"
                    :href="$pagination['href']"
                    :label="__('site_search.results.pagination')"
                />
            @endif
        @else
            {{-- Boş sorgu, çok kısa sorgu ya da sonuç yok: yönlendirici boş durum + panel menüsünden gelen bağlantılar. --}}
            @php
                $links = collect($chrome['header']['items'] ?? [])->filter(fn (array $item): bool => filled($item['href'] ?? null))->take(6);
            @endphp

            <x-ui.empty-state
                as="h2"
                variant="dashed"
                icon="magnifying-glass"
                :title="__('site_search.'.$state.'.title')"
                :description="__('site_search.'.$state.'.description', ['min' => $minChars])"
            >
                @if ($links->isNotEmpty())
                    <x-slot:actions>
                        @foreach ($links as $link)
                            <x-ui.button variant="outline" size="sm" :href="$link['href']">{{ $link['label'] }}</x-ui.button>
                        @endforeach
                    </x-slot:actions>
                @endif
            </x-ui.empty-state>
        @endif
    </div>
@endsection
