{{-- Yazım kuralları, yeni bileşen denetim listesi, kullanımdan kaldırma kuralı, durumlar, sürümler ve canlı kullanım raporu. --}}
@extends('ds.styleguide.shell')

@use('App\Support\DesignSystem\ComponentManifest')
@use('App\Support\DesignSystem\ComponentStatus')

@section('title', __('ds_catalog.guidelines.title').' · '.__('ds_styleguide.title'))

@php
    $toc = array_map(
        fn (string $id): array => ['id' => $id, 'label' => __('ds_catalog.guidelines.'.$id), 'level' => 2],
        ['writing', 'choice', 'checklist', 'lifecycle', 'deprecation', 'changelog', 'report'],
    );
@endphp

@section('page')
    <x-ui.page-header
        :title="__('ds_catalog.guidelines.title')"
        :description="__('ds_catalog.guidelines.lead')"
        :eyebrow="__('ds_styleguide.subtitle')"
        :breadcrumbs="[
            ['label' => __('ds_styleguide.title'), 'href' => route('design-system.index', $langQuery)],
            ['label' => __('ds_catalog.guidelines.title')],
        ]"
    />
    <p class="sg-meta">
        {{ __('ds_catalog.page.version', ['version' => ComponentManifest::VERSION]) }} · {{ __('ds_catalog.page.audited', ['date' => ComponentManifest::AUDITED_ON]) }}
    </p>
    <x-ui.styleguide.toc-inline :items="$toc" />

    @foreach (['writing' => 'disc'] as $id => $marker)
        <section id="{{ $id }}" class="sg-specimen" aria-labelledby="{{ $id }}-title">
            <x-ui.heading level="2" size="lg" id="{{ $id }}-title">{{ __('ds_catalog.guidelines.'.$id) }}</x-ui.heading>
            <x-ui.list :marker="$marker" class="ui-measure">
                @foreach (trans('ds_catalog.rules.'.$id) as $rule)
                    <x-ui.list.item>{{ $rule }}</x-ui.list.item>
                @endforeach
            </x-ui.list>
            @if ($id === 'writing')
                <x-ui.link :href="route('design-system.long-words', $langQuery)" hit>{{ __('ds_catalog.guidelines.longwords_link') }}</x-ui.link>
            @endif
        </section>
    @endforeach

    <section id="choice" class="sg-specimen" aria-labelledby="choice-title">
        <x-ui.heading level="2" size="lg" id="choice-title">{{ __('ds_catalog.guidelines.choice') }}</x-ui.heading>
        <x-ui.text tone="muted" class="sg-description">{{ __('ds_catalog.guidelines.choice_lead') }}</x-ui.text>
        <x-ui.table size="sm" responsive="stack">
            <x-ui.table.caption sr-only>{{ __('ds_catalog.guidelines.choice') }}</x-ui.table.caption>
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_catalog.guidelines.choice_question') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_catalog.guidelines.choice_use') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($choices as $row)
                    <x-ui.table.row>
                        <x-ui.table.cell header :label="__('ds_catalog.guidelines.choice_question')">{{ $row['question'] }}</x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.guidelines.choice_use')">
                            @foreach ($row['choices'] as $choice)
                                <x-ui.link :href="route('design-system.component', ['family' => $choice['slug'], ...$langQuery])" hit>{{ $choice['name'] }}</x-ui.link>@unless ($loop->last), @endunless
                            @endforeach
                        </x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    </section>

    <section id="checklist" class="sg-specimen" aria-labelledby="checklist-title">
        <x-ui.heading level="2" size="lg" id="checklist-title">{{ __('ds_catalog.guidelines.checklist') }}</x-ui.heading>
        <x-ui.list marker="decimal" class="ui-measure">
            @foreach (trans('ds_catalog.rules.checklist') as $rule)
                <x-ui.list.item>{{ $rule }}</x-ui.list.item>
            @endforeach
        </x-ui.list>
    </section>

    <section id="lifecycle" class="sg-specimen" aria-labelledby="lifecycle-title">
        <x-ui.heading level="2" size="lg" id="lifecycle-title">{{ __('ds_catalog.guidelines.lifecycle') }}</x-ui.heading>
        <x-ui.description-list variant="divided">
            @foreach (ComponentStatus::cases() as $status)
                <x-ui.description-list.item :term="__('ds_catalog.status.'.$status->value)">{{ __('ds_catalog.status_help.'.$status->value) }}</x-ui.description-list.item>
            @endforeach
        </x-ui.description-list>
    </section>

    <section id="deprecation" class="sg-specimen" aria-labelledby="deprecation-title">
        <x-ui.heading level="2" size="lg" id="deprecation-title">{{ __('ds_catalog.guidelines.deprecation') }}</x-ui.heading>
        <x-ui.list marker="disc" class="ui-measure">
            @foreach (trans('ds_catalog.rules.deprecation') as $rule)
                <x-ui.list.item>{{ $rule }}</x-ui.list.item>
            @endforeach
        </x-ui.list>
    </section>

    <section id="changelog" class="sg-specimen" aria-labelledby="changelog-title">
        <x-ui.heading level="2" size="lg" id="changelog-title">{{ __('ds_catalog.guidelines.changelog') }}</x-ui.heading>
        @foreach ($changelog as $entry)
            <article class="sg-release" aria-labelledby="release-{{ $entry['version'] }}">
                <x-ui.heading level="3" size="base" id="release-{{ $entry['version'] }}">
                    {{ $entry['version'] }}@if ($entry['date'] !== null) <span class="sg-meta"><time datetime="{{ $entry['date'] }}">{{ $entry['date'] }}</time></span>@endif
                </x-ui.heading>
                <x-ui.list marker="disc" class="ui-measure">
                    @foreach ($entry['items'] as $item)
                        <x-ui.list.item>{{ $item }}</x-ui.list.item>
                    @endforeach
                </x-ui.list>
            </article>
        @endforeach
    </section>

    <section id="report" class="sg-specimen" aria-labelledby="report-title">
        <x-ui.heading level="2" size="lg" id="report-title">{{ __('ds_catalog.guidelines.report') }}</x-ui.heading>
        <x-ui.text tone="muted" class="sg-description">{{ __('ds_catalog.guidelines.report_lead') }}</x-ui.text>
        <nav class="sg-filters" aria-label="{{ __('ds_catalog.guidelines.report_filter') }}">
            @foreach (['all', 'mismatch', 'unused'] as $value)
                <x-ui.link :href="route('design-system.guidelines', [...$langQuery, 'filter' => $value, 'sort' => $reportSort]).'#report'" :current="$reportFilter === $value" hit>{{ __('ds_catalog.guidelines.report_'.$value) }}</x-ui.link>
            @endforeach
        </nav>
        <x-ui.table size="sm" responsive="stack">
            <x-ui.table.caption sr-only>{{ __('ds_catalog.guidelines.report_caption') }}</x-ui.table.caption>
            <x-ui.table.header>
                <x-ui.table.row>
                    @foreach (['component' => 'name', 'status' => 'status', 'count' => 'files', 'check' => null] as $column => $sort)
                        <x-ui.table.head>
                            @if ($sort === null)
                                {{ __('ds_catalog.guidelines.'.$column) }}
                            @else
                                <x-ui.link :href="route('design-system.guidelines', [...$langQuery, 'filter' => $reportFilter, 'sort' => $sort]).'#report'" :current="$reportSort === $sort">{{ __('ds_catalog.guidelines.'.$column) }}</x-ui.link>
                            @endif
                        </x-ui.table.head>
                    @endforeach
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($report as $row)
                    <x-ui.table.row data-sg-usage="{{ $row['name'] }}">
                        <x-ui.table.cell header :label="__('ds_catalog.guidelines.component')">
                            <x-ui.link :href="route('design-system.component', ['family' => $row['slug'], ...$langQuery])" hit><code>{{ $row['name'] }}</code></x-ui.link>
                        </x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.guidelines.status')"><x-ui.styleguide.status :status="$row['status']" /></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.guidelines.count')" numeric>{{ $row['count'] }}</x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.guidelines.check')">{{ __($row['mismatch'] ? 'ds_catalog.guidelines.mismatch' : 'ds_catalog.guidelines.consistent') }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    </section>
@endsection
