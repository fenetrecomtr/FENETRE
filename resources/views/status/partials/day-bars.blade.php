{{--
    Bir hizmetin (bileşenin) 90 günlük durumu: tasarım sisteminin gün izleyicisi (`x-ui.tracker`; metin özeti, ok tuşlarıyla gezinme, her gün
    ekran okuyucuya okunur) ve altında yalnız sorunlu günlerin tablosu.
    Değişkenler: $service (`StatusPagePresenter` bileşen dizisi; adı `$component` olamaz: Blade bileşen etiketleri o değişkeni kullanır), $historyDays.
--}}
@php
    $barsLabel = __('site_support_status.status.bars.summary', ['days' => $historyDays]);
    $barsSummary = $service['issues'] === []
        ? __('site_support_status.status.bars.clear', ['days' => $historyDays])
        : trans_choice('monitoring_status.tracker_issues', count($service['issues']), ['days' => $historyDays, 'count' => count($service['issues'])]);
@endphp

<x-ui.tracker
    :label="$service['name'].': '.$barsLabel"
    :summary="$barsSummary"
    :days="$service['bars']"
    :start="__('site_support_status.status.bars.older', ['days' => $historyDays])"
    :end="__('site_support_status.status.bars.today')"
/>

<x-ui.collapsible>
    <x-slot:trigger>{{ __('site_support_status.status.bars.details') }}</x-slot:trigger>

    @if ($service['issues'] === [])
        <x-ui.text variant="small" tone="muted">{{ __('site_support_status.status.bars.clear', ['days' => $historyDays]) }}</x-ui.text>
    @else
        <x-ui.table size="sm" :label="$barsLabel">
            <x-ui.table.caption sr-only>{{ $service['name'] }}: {{ $barsLabel }}</x-ui.table.caption>
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('site_support_status.status.bars.columns.day') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('site_support_status.status.bars.columns.status') }}</x-ui.table.head>
                    <x-ui.table.head align="end">{{ __('site_support_status.status.bars.columns.downtime') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($service['issues'] as $bar)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="__('site_support_status.status.bars.columns.day')"><time class="status-day" datetime="{{ $bar['iso'] }}">{{ $bar['shortDay'] }}</time></x-ui.table.cell>
                        <x-ui.table.cell :label="__('site_support_status.status.bars.columns.status')">{{ $bar['status'] }}</x-ui.table.cell>
                        <x-ui.table.cell align="end" :label="__('site_support_status.status.bars.columns.downtime')">{{ $bar['minutes'] ?? '–' }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    @endif
</x-ui.collapsible>
