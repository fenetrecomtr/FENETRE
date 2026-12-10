{{--
    Bileşen dizini: kategoriye göre gruplu. Arama ve durum süzgeci JS'siz çalışır (`?q=`, `?status=` sunucuda süzer); betik varsa liste
    yazarken süzülür (`/` tuşu aramaya odaklanır). Sayfa makine okunur manifestin bağlantısını da taşır.
--}}
@extends('ds.styleguide.shell')

@section('title', __('ds_catalog.components.title').' · '.__('ds_styleguide.title'))

@php
    $visible = collect($groups)->flatten(1)->where('visible', true)->count();
    $filterQuery = fn (?string $status): array => array_filter([...$langQuery, 'q' => $query ?: null, 'status' => $status]);
@endphp

@section('page')
    <x-ui.page-header
        :title="__('ds_catalog.components.title')"
        :description="__('ds_catalog.components.lead')"
        :eyebrow="__('ds_styleguide.subtitle')"
        :breadcrumbs="[
            ['label' => __('ds_styleguide.title'), 'href' => route('design-system.index', $langQuery)],
            ['label' => __('ds_catalog.components.title')],
        ]"
    />

    <form class="ui-inline-form sg-search" method="get" action="{{ route('design-system.components') }}" role="search" data-sg-search>
        @foreach ([...$langQuery, 'status' => $status] as $name => $value)
            @if ($value !== null)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <x-ui.field for="sg-search" :label="__('ds_catalog.search.label')" :help="__('ds_catalog.search.hint')">
            <x-ui.input id="sg-search" name="q" type="search" :value="$query" :placeholder="__('ds_catalog.search.placeholder')" autocomplete="off" />
        </x-ui.field>
        <x-ui.button type="submit" variant="outline">{{ __('ds_catalog.search.submit') }}</x-ui.button>
        @if ($query !== '')
            <x-ui.button :href="route('design-system.components', array_filter([...$langQuery, 'status' => $status]))" variant="ghost">{{ __('ds_catalog.search.clear') }}</x-ui.button>
        @endif
    </form>

    <nav class="sg-filters" aria-label="{{ __('ds_catalog.filter.label') }}">
        @foreach (['' => 'all', 'stable' => 'stable', 'reserve' => 'reserve'] as $value => $key)
            <x-ui.link :href="route('design-system.components', $filterQuery($value === '' ? null : $value))" :current="($status ?? '') === $value" hit>{{ __('ds_catalog.filter.'.$key) }}</x-ui.link>
        @endforeach
    </nav>

    <p
        class="sg-meta"
        role="status"
        data-sg-count
        data-template-one="{{ trans_choice('ds_catalog.search.count', 1, ['count' => '__count__']) }}"
        data-template-other="{{ trans_choice('ds_catalog.search.count', 2, ['count' => '__count__']) }}"
    >{{ trans_choice('ds_catalog.search.count', $visible, ['count' => $visible]) }}</p>

    @foreach ($groups as $category => $rows)
        <section class="sg-index-group" aria-labelledby="category-{{ $category }}" data-sg-group>
            <x-ui.heading level="2" size="lg" id="category-{{ $category }}">{{ __('ds_catalog.categories.'.$category) }}</x-ui.heading>
            <ul class="sg-index">
                @foreach ($rows as $row)
                    <li class="sg-index-item" data-sg-item="{{ $row['haystack'] }}" @unless ($row['visible']) hidden @endunless>
                        <p class="sg-index-head">
                            <x-ui.link :href="route('design-system.component', ['family' => $row['slug'], ...$langQuery])" hit>{{ $row['name'] }}</x-ui.link>
                            <x-ui.styleguide.status :status="$row['status']" />
                        </p>
                        <p class="sg-meta"><code class="sg-code">x-ui.{{ $row['family'] }}</code></p>
                        <x-ui.text variant="small" tone="muted">{{ $row['use'] }}</x-ui.text>
                        <p class="sg-meta">
                            {{ __('ds_catalog.page.since', ['version' => $row['since']]) }}
                            · {{ $row['unused'] ? __('ds_catalog.page.unused') : trans_choice('ds_catalog.page.used', $row['files'], ['count' => $row['files']]) }}
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <div data-sg-empty @if ($visible > 0) hidden @endif>
        <x-ui.empty-state icon="magnifying-glass" :title="__('ds_catalog.search.empty')" />
    </div>

    <p class="sg-meta">
        <x-ui.link :href="route('design-system.manifest')" hit>{{ __('ds_catalog.page.manifest_export') }}</x-ui.link>
    </p>
@endsection
