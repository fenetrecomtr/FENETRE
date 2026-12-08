{{-- Bileşenin özellik tablosu (manifestten): ad, tür ve izinli değerler, varsayılan, zorunluluk, açıklama. Props: contract. --}}
@props(['contract'])

@php
    $format = fn (mixed $value): string => match (true) {
        $value === null => '—',
        is_bool($value) => $value ? 'true' : 'false',
        is_array($value) => $value === [] ? '[]' : (string) json_encode($value),
        default => (string) $value,
    };
    $caption = __('ds_catalog.table.props_caption', ['component' => '<'.$contract->name.'>']);
@endphp

<div {{ $attributes->class(['sg-contract']) }} data-sg-props="{{ $contract->name }}">
    @if ($contract->props === [])
        <x-ui.text variant="small" tone="muted"><code class="sg-code">&lt;{{ $contract->name }}&gt;</code> {{ __('ds_catalog.page.props_none') }}</x-ui.text>
    @else
        <x-ui.table size="sm" responsive="stack">
            <x-ui.table.caption>{{ $caption }}</x-ui.table.caption>
            <x-ui.table.header>
                <x-ui.table.row>
                    @foreach (['name', 'type', 'default', 'description'] as $column)
                        <x-ui.table.head>{{ __('ds_catalog.table.'.$column) }}</x-ui.table.head>
                    @endforeach
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($contract->props as $prop)
                    <x-ui.table.row>
                        <x-ui.table.cell header :label="__('ds_catalog.table.name')">
                            <code class="sg-code">{{ $prop->name }}</code>
                            @if ($prop->required)
                                <x-ui.badge size="sm" variant="outline">{{ __('ds_catalog.table.required') }}</x-ui.badge>
                            @endif
                        </x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.table.type')">
                            <span class="sg-type">{{ $prop->type }}@if ($prop->allowed !== []): <code class="sg-code">{{ implode(' | ', $prop->allowed) }}</code>@endif</span>
                        </x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.table.default')"><code class="sg-code">{{ $format($prop->default) }}</code></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_catalog.table.description')">
                            {{ $contract->describe($prop) }}
                            @php($help = collect($prop->allowed)->mapWithKeys(fn (string $value): array => [$value => $contract->valueHelp($prop, $value)])->filter())
                            @if ($help->isNotEmpty())
                                <ul class="sg-values">
                                    @foreach ($help as $value => $text)
                                        <li><code class="sg-code">{{ $value }}</code> {{ $text }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    @endif
</div>
