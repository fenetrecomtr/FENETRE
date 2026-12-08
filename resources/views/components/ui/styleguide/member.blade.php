{{--
    Bileşen sayfasında tek bir bileşen: durum, sürüm, kullanım, erişilebilirlik, özellikler, yuvalar, klavye, olaylar, varyant/boyut
    matrisi ve durum matrisi. Props: contract, files (kullanan dosya sayısı), matrix, states, accessibility (kalıp/rol/ölçüt kaydı).
--}}
@props(['contract', 'files' => 0, 'matrix' => [], 'states' => [], 'accessibility' => null])

@php
    $id = 'component-'.\Illuminate\Support\Str::slug($contract->name);
    $keyLabel = fn (string $keys): string => preg_replace_callback('/\{(\w+)\}/', fn (array $match): string => __('ds_catalog.keynames.'.$match[1]), $keys);
@endphp

<section id="{{ $id }}" class="sg-specimen" aria-labelledby="{{ $id }}-title">
    <header class="sg-specimen-head">
        <x-ui.heading level="2" size="lg" id="{{ $id }}-title"><code>&lt;{{ $contract->name }}&gt;</code></x-ui.heading>
        <p class="sg-names">
            <x-ui.styleguide.status :status="$contract->status" />
            <span class="sg-meta">{{ __('ds_catalog.page.since', ['version' => $contract->since]) }}</span>
            <span class="sg-meta">{{ $files > 0 ? trans_choice('ds_catalog.page.used', $files, ['count' => $files]) : __('ds_catalog.page.unused') }}</span>
            @if ($contract->successor !== null)
                <span class="sg-meta">{{ __('ds_catalog.page.successor') }}: <code class="sg-code">&lt;{{ $contract->successor }}&gt;</code></span>
            @endif
        </p>
    </header>

    <h3 class="sg-subtitle">{{ __('ds_catalog.page.accessibility') }}</h3>
    <x-ui.text class="sg-description">{{ $contract->accessibility() }}</x-ui.text>
    @if ($accessibility !== null)
        <x-ui.description-list variant="divided" size="sm">
            <x-ui.description-list.item :term="__('ds_catalog.page.a11y_pattern')">{{ $accessibility['pattern'] }}</x-ui.description-list.item>
            @if ($accessibility['role'] !== null)
                <x-ui.description-list.item :term="__('ds_catalog.page.a11y_role')"><code class="sg-code">{{ $accessibility['role'] }}</code></x-ui.description-list.item>
            @endif
            <x-ui.description-list.item :term="__('ds_catalog.page.a11y_wcag')">
                <span class="sg-names">
                    @foreach ($accessibility['wcag'] as $criterion)
                        <code class="sg-code">{{ $criterion }}</code>
                    @endforeach
                </span>
            </x-ui.description-list.item>
        </x-ui.description-list>
    @endif

    <h3 class="sg-subtitle">{{ __('ds_catalog.page.props') }}</h3>
    <x-ui.styleguide.props-table :contract="$contract" />

    <h3 class="sg-subtitle">{{ __('ds_catalog.page.keyboard') }}</h3>
    @if ($contract->keyboard === [])
        <x-ui.text variant="small" tone="muted">{{ __('ds_catalog.page.keyboard_none') }}</x-ui.text>
    @else
        <x-ui.table size="sm" responsive="stack">
            <x-ui.table.caption sr-only>{{ __('ds_catalog.table.keys_caption', ['component' => $contract->name]) }}</x-ui.table.caption>
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_catalog.table.keys') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_catalog.table.result') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($contract->keyboard as $keys => $action)
                    <x-ui.table.row>
                        <x-ui.table.cell header :label="__('ds_catalog.table.keys')"><x-ui.kbd>{{ $keyLabel($keys) }}</x-ui.kbd></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.table.result')">{{ __('ds_catalog.keys.'.$action) }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    @endif

    @if ($contract->events !== [])
        <h3 class="sg-subtitle">{{ __('ds_catalog.page.events') }}</h3>
        <x-ui.description-list variant="divided" size="sm">
            @foreach ($contract->events as $event => $direction)
                <x-ui.description-list.item :term="__('ds_catalog.directions.'.$direction)"><code class="sg-code">{{ $event }}</code></x-ui.description-list.item>
            @endforeach
        </x-ui.description-list>
    @endif

    @if ($matrix !== [])
        <h3 class="sg-subtitle">{{ __('ds_catalog.page.matrix') }}</h3>
        <ul class="sg-matrix">
            @foreach ($matrix as $cell)
                <li class="sg-cell" data-sg-variant="{{ $cell['variant'] }}" data-sg-size="{{ $cell['size'] }}">
                    <code class="sg-code">{{ $cell['label'] }}</code>
                    <div class="sg-cell-stage">{!! $cell['html'] !!}</div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($states !== [])
        <h3 class="sg-subtitle">{{ __('ds_catalog.page.states') }}</h3>
        <x-ui.text variant="small" tone="muted">{{ __('ds_catalog.page.states_lead') }}</x-ui.text>
        <p class="sg-meta" data-sg-states-note hidden>{{ __('ds_catalog.page.states_unavailable') }}</p>
        <ul class="sg-matrix">
            @foreach ($states as $cell)
                <li class="sg-cell">
                    <span class="sg-meta">{{ __('ds_catalog.states.'.$cell['state']) }}</span>
                    <div class="sg-cell-stage" data-sg-state="{{ $cell['state'] }}">{!! $cell['html'] !!}</div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
