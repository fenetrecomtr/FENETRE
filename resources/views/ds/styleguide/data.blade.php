{{-- Veri ve içerik bileşenleri kataloğu: kart, tablo, liste, istatistik, akordeon, sekme, sayfalama, ilerleme, zaman çizelgesi, uyarı, kod, alıntı. --}}
@extends('ds.styleguide.shell')
@use('Illuminate\Support\Number')

@section('title', __('ds_styleguide.pages.data').' · '.__('ds_styleguide.title'))

@php
    $options = trans('ds_styleguide.s.options');
    $people = trans('ds_styleguide.s.people');
    $statuses = trans('ds_styleguide.s.statuses');
    $statusVariants = ['info', 'success', 'warning', 'destructive'];
    $rows = trans('ds_styleguide.data.rows');
    $topics = trans('ds_styleguide.s.topics');

    // Sayı, yüzde ve tutarlar etkin dile göre biçimlenir (`Number`): ondalık/binlik ayracı ve yüzde yazımı dile göre değişir.
    $locale = app()->getLocale();
    $formatAmount = fn (int|float $value): string => Number::format($value, 2, locale: $locale);
    // İşaretli değişim: pozitif `+`, negatif gerçek eksi işareti (U+2212; kısa çizgi değil).
    $formatDelta = fn (float $value): string => ($value < 0 ? "\u{2212}" : ($value > 0 ? '+' : '')).Number::percentage(abs($value), 1, locale: $locale);

    // Kod örneği: dile bağlı değildir (bileşen kullanımı); heredoc kaçışlamayı çağrıya bırakır.
    $codeSample = <<<'CODE'
    <x-ui.button variant="outline" size="sm" icon="plus">
        Add
    </x-ui.button>
    CODE;

    $toc = [
        ['id' => 'cards', 'label' => __('ds_styleguide.groups.data.cards'), 'level' => 2],
        ['id' => 'tables', 'label' => __('ds_styleguide.groups.data.tables'), 'level' => 2],
        ['id' => 'lists', 'label' => __('ds_styleguide.groups.data.lists'), 'level' => 3],
    ];
@endphp

@section('page')
    {{-- Kart --}}
    <x-ui.styleguide.specimen id="cards" :names="['card', 'card.header', 'card.title', 'card.description', 'card.content', 'card.footer', 'card.media']" :title="__('ds_styleguide.groups.data.cards')" :description="__('ds_styleguide.notes.cards')" layout="grid">
        @foreach (['default', 'outline', 'muted', 'ghost'] as $variant)
            <x-ui.card :variant="$variant" :size="$variant === 'ghost' ? 'sm' : 'md'">
                <x-ui.card.header>
                    <x-ui.card.title>{{ $topics[$loop->index]['title'] }}</x-ui.card.title>
                    <x-ui.card.description>{{ $topics[$loop->index]['text'] }}</x-ui.card.description>
                </x-ui.card.header>
                <x-ui.card.content>
                    <x-ui.badge variant="soft">{{ __('ds_styleguide.variants.'.$variant) }}</x-ui.badge>
                </x-ui.card.content>
                <x-ui.card.footer>
                    <x-ui.button size="sm" variant="outline">{{ __('ds_styleguide.s.action_continue') }}</x-ui.button>
                </x-ui.card.footer>
            </x-ui.card>
        @endforeach
        <x-ui.card size="sm">
            <x-ui.card.media class="sg-card-media"><x-ui.icon name="photo" size="lg" /></x-ui.card.media>
            <x-ui.card.header>
                <x-ui.card.title>{{ $topics[0]['title'] }}</x-ui.card.title>
                <x-ui.card.description>{{ $topics[0]['text'] }}</x-ui.card.description>
            </x-ui.card.header>
        </x-ui.card>
        <x-ui.card :href="'#cards'" interactive>
            <x-ui.card.header>
                <x-ui.card.title>{{ __('ds_styleguide.data.card_link') }}</x-ui.card.title>
                <x-ui.card.description>{{ $topics[0]['text'] }}</x-ui.card.description>
            </x-ui.card.header>
        </x-ui.card>
        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title href="#cards">{{ __('ds_styleguide.data.card_title_link') }}</x-ui.card.title>
                <x-ui.card.description>{{ $topics[1]['text'] }}</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.footer>
                <x-ui.button size="sm" variant="outline">{{ __('ds_styleguide.s.action_continue') }}</x-ui.button>
            </x-ui.card.footer>
        </x-ui.card>
    </x-ui.styleguide.specimen>

    {{-- Tablo --}}
    <x-ui.styleguide.specimen id="tables" :names="['table', 'table.caption', 'table.header', 'table.body', 'table.row', 'table.head', 'table.cell', 'table.footer', 'table.empty']" :title="__('ds_styleguide.groups.data.tables')" :description="__('ds_styleguide.notes.tables')" layout="stack">
        <x-ui.table variant="striped" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.data.tables')])">
            <x-ui.table.caption sr-only>{{ __('ds_styleguide.data.table_caption') }}</x-ui.table.caption>
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head sort="none" href="#tables">{{ __('ds_styleguide.data.col_name') }}</x-ui.table.head>
                    <x-ui.table.head align="center">{{ __('ds_styleguide.data.col_status') }}</x-ui.table.head>
                    <x-ui.table.head numeric sort="asc" href="#tables">{{ __('ds_styleguide.data.col_amount') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($rows as $row)
                    <x-ui.table.row :selected="$loop->first">
                        <x-ui.table.cell :label="__('ds_styleguide.data.col_name')" header>{{ $row }}</x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.data.col_status')" align="center"><x-ui.badge :variant="$statusVariants[$loop->index % count($statuses)]" size="sm">{{ $statuses[$loop->index % count($statuses)] }}</x-ui.badge></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.data.col_amount')" align="end" numeric>{{ $formatAmount(1250 * $loop->iteration) }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
            <x-ui.table.footer>
                <x-ui.table.row>
                    <x-ui.table.cell header>{{ __('ds_styleguide.data.total') }}</x-ui.table.cell>
                    <x-ui.table.cell></x-ui.table.cell>
                    <x-ui.table.cell align="end" numeric>{{ $formatAmount(array_sum(array_map(fn (int $n): int => 1250 * $n, range(1, count($rows))))) }}</x-ui.table.cell>
                </x-ui.table.row>
            </x-ui.table.footer>
        </x-ui.table>

        <x-ui.table variant="default" size="sm" responsive="stack" :label="__('ds_styleguide.data.table_stack')">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.data.col_name') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.data.col_status') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach (array_slice($rows, 0, 2) as $row)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="__('ds_styleguide.data.col_name')">{{ $row }}</x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.data.col_status')"><x-ui.badge :variant="$statusVariants[$loop->index]" size="sm">{{ $statuses[$loop->index] }}</x-ui.badge> {{ $topics[$loop->index]['title'] }} <x-ui.link href="#tables">{{ __('ds_styleguide.s.action_continue') }}</x-ui.link></x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>

        <x-ui.table size="sm" sticky-header class="sg-table-scroll" :label="__('ds_styleguide.data.table_sticky')">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.data.col_name') }}</x-ui.table.head>
                    <x-ui.table.head numeric>{{ __('ds_styleguide.data.col_amount') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach (range(1, 12) as $index)
                    <x-ui.table.row>
                        <x-ui.table.cell header truncate :title="$rows[$index % count($rows)]">{{ $rows[$index % count($rows)] }}</x-ui.table.cell>
                        <x-ui.table.cell numeric>{{ $formatAmount(1250 * $index) }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>

        <x-ui.table variant="plain" size="sm" :label="__('ds_styleguide.data.table_empty')">
            <x-ui.table.body>
                <x-ui.table.empty :colspan="2">{{ __('ds_styleguide.data.table_empty') }}</x-ui.table.empty>
            </x-ui.table.body>
        </x-ui.table>
    </x-ui.styleguide.specimen>

    {{-- Liste --}}
    <x-ui.styleguide.specimen id="lists" :names="['list', 'list.item']" :title="__('ds_styleguide.groups.data.lists')" :description="__('ds_styleguide.notes.lists')" layout="grid">
        <x-ui.list variant="boxed">
            @foreach ($topics as $topic)
                <x-ui.list.item :title="$topic['title']" :description="$topic['text']" icon="check-circle" :meta="$statuses[$loop->index]" />
            @endforeach
        </x-ui.list>
        <x-ui.list variant="divided">
            @foreach ($people as $person)
                <x-ui.list.item :title="$person" :avatar-name="$person" href="#lists" :current="$loop->first" />
            @endforeach
        </x-ui.list>
        <x-ui.list marker="disc" variant="plain">
            @foreach ($options as $option)
                <x-ui.list.item>{{ $option }}</x-ui.list.item>
            @endforeach
        </x-ui.list>
        <x-ui.list marker="decimal" variant="plain" size="sm">
            @foreach ($options as $option)
                <x-ui.list.item>{{ $option }}</x-ui.list.item>
            @endforeach
        </x-ui.list>
        <x-ui.list marker="index">
            @foreach ($options as $option)
                <x-ui.list.item>{{ $option }}</x-ui.list.item>
            @endforeach
        </x-ui.list>
    </x-ui.styleguide.specimen>

    {{-- Tanım listesi --}}
    <x-ui.styleguide.specimen id="descriptions" :names="['description-list', 'description-list.item']" :title="__('ds_styleguide.groups.data.descriptions')" :description="__('ds_styleguide.notes.descriptions')" layout="stack">
        @foreach (['stacked', 'inline', 'divided', 'divided'] as $variant)
            <x-ui.description-list :variant="$variant" :size="$loop->last ? 'sm' : 'md'">
                @foreach (trans('ds_styleguide.data.facts') as $fact)
                    <x-ui.description-list.item :term="$fact['term']">{{ $fact['value'] }}</x-ui.description-list.item>
                @endforeach
                <x-ui.description-list.item :term="__('ds_styleguide.data.fact_note')" />
            </x-ui.description-list>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- İstatistik --}}
    <x-ui.styleguide.specimen id="stats" :names="['stat', 'stat.group']" :title="__('ds_styleguide.groups.data.stats')" :description="__('ds_styleguide.notes.stats')" layout="stack">
        <x-ui.stat.group :columns="3">
            <x-ui.stat variant="card" :label="__('ds_styleguide.data.stat_users')" :value="Number::format(12480, locale: $locale)" :delta="$formatDelta(4.2)" trend="up" icon="users" :description="__('ds_styleguide.data.stat_period')" />
            <x-ui.stat variant="card" :label="__('ds_styleguide.data.stat_response')" :value="Number::format(1.8, 1, locale: $locale).' s'" :delta="$formatDelta(-12)" trend="down" sentiment="positive" icon="clock" :description="__('ds_styleguide.data.stat_period')" />
            <x-ui.stat variant="card" :label="__('ds_styleguide.data.stat_cancel')" :value="Number::percentage(2.4, 1, locale: $locale)" :delta="$formatDelta(0)" trend="flat" icon="chart-bar" :description="__('ds_styleguide.data.stat_period')" />
        </x-ui.stat.group>
        @foreach ([2, 4] as $columns)
            <x-ui.stat.group :columns="$columns">
                @foreach (range(1, $columns) as $index)
                    <x-ui.stat variant="card" :label="[__('ds_styleguide.data.stat_users'), __('ds_styleguide.data.stat_response'), __('ds_styleguide.data.stat_cancel'), __('ds_styleguide.data.stat_one')][$index - 1]" :value="Number::format($index * 128, locale: $locale)" :delta="$index === 1 ? $formatDelta(4) : null" :trend="$index === 1 ? 'up' : null" />
                @endforeach
            </x-ui.stat.group>
        @endforeach
        <x-ui.stat.group :columns="5">
            @foreach (['success', 'warning', 'destructive', 'info', 'muted'] as $index => $tone)
                <x-ui.stat variant="card" :tone="$tone" :dimmed="$tone === 'muted'" :label="[__('ds_styleguide.data.stat_users'), __('ds_styleguide.data.stat_response'), __('ds_styleguide.data.stat_cancel'), __('ds_styleguide.data.stat_one'), __('ds_styleguide.data.stat_three')][$index]" :value="Number::format($tone === 'muted' ? 0 : ($index + 1) * 12, locale: $locale)" />
            @endforeach
        </x-ui.stat.group>
        <x-ui.stat :label="__('ds_styleguide.data.stat_users')" :value="Number::format(12480, locale: $locale)" :delta="$formatDelta(4.2)" trend="up" />
        <x-ui.stat :label="__('ds_styleguide.data.stat_cancel')" :value="Number::percentage(2.4, 1, locale: $locale)" :delta="$formatDelta(-0.6)" trend="down" sentiment="positive" :description="__('ds_styleguide.data.stat_period')" />
    </x-ui.styleguide.specimen>

    {{-- Boş durum --}}
    <x-ui.styleguide.specimen id="empty" :names="['empty-state']" :title="__('ds_styleguide.groups.data.empty')" :description="__('ds_styleguide.notes.empty')" layout="grid">
        <x-ui.empty-state variant="dashed" icon="inbox" :title="__('ds_styleguide.data.empty_title')" :description="__('ds_styleguide.data.empty_text')">
            <x-slot:actions><x-ui.button size="sm" icon="plus">{{ __('ds_styleguide.s.action_add') }}</x-ui.button></x-slot:actions>
        </x-ui.empty-state>
        <x-ui.empty-state variant="card" icon="magnifying-glass" :title="__('ds_styleguide.data.empty_title')" :description="__('ds_styleguide.data.empty_text')" />
        <x-ui.empty-state icon="inbox" size="sm" :title="__('ds_styleguide.data.empty_title')" :description="__('ds_styleguide.data.empty_text')" />
    </x-ui.styleguide.specimen>

    {{-- Akordeon ve SSS --}}
    <x-ui.styleguide.specimen id="accordion" :names="['accordion', 'accordion.item', 'faq']" :title="__('ds_styleguide.groups.data.accordion')" :description="__('ds_styleguide.notes.accordion')" layout="grid">
        <x-ui.accordion variant="separated" group="sg-accordion">
            @foreach (array_slice($topics, 0, 3) as $topic)
                <x-ui.accordion.item :title="$topic['title']" :open="$loop->first">{{ $topic['text'] }}</x-ui.accordion.item>
            @endforeach
        </x-ui.accordion>
        <x-ui.accordion variant="flush" group="sg-accordion-flush">
            @foreach (array_slice($topics, 0, 3) as $topic)
                <x-ui.accordion.item :title="$topic['title']">{{ $topic['text'] }}</x-ui.accordion.item>
            @endforeach
        </x-ui.accordion>
        <x-ui.faq :items="trans('ds_styleguide.s.faq')" group="sg-faq" :open="0" />
    </x-ui.styleguide.specimen>

    {{-- Sekmeler --}}
    <x-ui.styleguide.specimen id="tabs" :names="['tabs', 'tabs.list', 'tabs.trigger', 'tabs.panel']" :title="__('ds_styleguide.groups.data.tabs')" :description="__('ds_styleguide.notes.tabs')" layout="grid">
        @foreach ([['line', 'md'], ['pill', 'md'], ['line', 'sm']] as [$variant, $size])
            <x-ui.tabs :name="'sg-tabs-'.$loop->iteration" :variant="$variant" :size="$size">
                <x-ui.tabs.list :label="__('ds_styleguide.groups.data.tabs')">
                    @foreach (array_slice($topics, 0, 3) as $topic)
                        <x-ui.tabs.trigger :tab="'t'.$loop->iteration" :count="$variant === 'pill' ? $loop->iteration * 3 : null" :disabled="$size === 'sm' && $loop->last">{{ $topic['title'] }}</x-ui.tabs.trigger>
                    @endforeach
                </x-ui.tabs.list>
                @foreach (array_slice($topics, 0, 3) as $topic)
                    <x-ui.tabs.panel :tab="'t'.$loop->iteration">
                        <x-ui.text tone="muted">{{ $topic['text'] }}</x-ui.text>
                    </x-ui.tabs.panel>
                @endforeach
            </x-ui.tabs>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Sayfalama --}}
    <x-ui.styleguide.specimen id="pagination" :names="['pagination']" :title="__('ds_styleguide.groups.data.pagination')" :description="__('ds_styleguide.notes.pagination')" layout="stack">
        <x-ui.pagination :current="4" :last="12" href="#pagination" />
        <x-ui.pagination :current="2" :last="5" href="#pagination" variant="simple" size="sm" :label="__('ds_styleguide.data.pagination_simple')" />
    </x-ui.styleguide.specimen>

    {{-- İlerleme --}}
    <x-ui.styleguide.specimen id="progress" :names="['progress']" :title="__('ds_styleguide.groups.data.progress')" :description="__('ds_styleguide.notes.progress')" layout="stack">
        <x-ui.progress :value="64" :label="__('ds_styleguide.data.progress_label')" show-value />
        <x-ui.progress :value="100" variant="success" :label="__('ds_styleguide.data.progress_label')" />
        <x-ui.progress :value="35" variant="warning" size="sm" :label="__('ds_styleguide.data.progress_label')" />
        <x-ui.progress :value="18" variant="destructive" :label="__('ds_styleguide.data.progress_label')" />
        <x-ui.progress :label="__('ds.loading')" />
    </x-ui.styleguide.specimen>

    {{-- Zaman çizelgesi --}}
    <x-ui.styleguide.specimen id="timeline" :names="['timeline', 'timeline.item']" :title="__('ds_styleguide.groups.data.timeline')" :description="__('ds_styleguide.notes.timeline')" layout="grid">
        @foreach ([['default', 'md'], ['icon', 'md'], ['default', 'sm']] as [$variant, $size])
            <x-ui.timeline :variant="$variant" :size="$size" :label="__('ds_styleguide.groups.data.timeline').' '.$loop->iteration">
                @foreach (array_slice($topics, 0, 3) as $topic)
                    <x-ui.timeline.item :title="$topic['title']" :description="$topic['text']" :time="__('ds_styleguide.data.time_step', ['n' => $loop->iteration])" :status="$variant === 'default' && $size === 'sm' ? 'default' : ['complete', 'current', 'upcoming'][$loop->index]" icon="check" />
                @endforeach
            </x-ui.timeline>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Fiyat ve plan --}}
    <x-ui.styleguide.specimen id="plans" :names="['price', 'plan', 'plan.group', 'plan.features']" :title="__('ds_styleguide.groups.data.plans')" :description="__('ds_styleguide.notes.plans')" layout="stack">
        @foreach (['card', 'row'] as $planLayout)
            <x-ui.plan.group :layout="$planLayout">
                @foreach (['start', 'business'] as $planIndex => $planKey)
                    <x-ui.plan :name="__('ds_styleguide.data.plan_'.$planKey)" :description="__('ds_styleguide.data.plan_'.$planKey.'_text')" :layout="$planLayout" :featured="$planIndex === 1">
                        <x-ui.plan.features :label="__('ds_styleguide.data.plan_'.$planKey)" :items="array_map(fn (string $name): array => ['name' => $name], array_values($options))" :limit="2" :more="__('ds_styleguide.data.plan_more')" />
                        <x-slot:price>
                            <x-ui.price :amount="$planIndex === 0 ? null : Number::currency(149, 'EUR', $locale)" :period="__('ds_styleguide.data.plan_period')" :size="$planLayout === 'card' ? 'lg' : 'md'" />
                        </x-slot:price>
                        <x-slot:actions>
                            <x-ui.button :variant="$planIndex === 1 ? 'default' : 'outline'" full>{{ __('ds_styleguide.s.action_continue') }}</x-ui.button>
                        </x-slot:actions>
                    </x-ui.plan>
                @endforeach
            </x-ui.plan.group>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Gün izleyici --}}
    <x-ui.styleguide.specimen id="tracker" :names="['tracker']" :title="__('ds_styleguide.groups.data.tracker')" :description="__('ds_styleguide.notes.tracker')" layout="stack">
        @php
            // Gün etiketi durumun yerel adından türer: renk, desen ve okunan metin her zaman aynı durumu anlatır.
            $trackerStates = ['operational', 'operational', 'degraded', 'operational', 'partial-outage', 'major-outage', 'maintenance', 'no-data'];
        @endphp
        <x-ui.tracker
            :label="__('ds_styleguide.groups.data.tracker')"
            :summary="__('ds_styleguide.data.tracker_summary')"
            :days="array_map(fn (int $day): array => ['state' => $trackerStates[$day % 8], 'label' => __('ds_styleguide.data.time_step', ['n' => $day + 1]).' · '.__('ds_data.tracker_state.'.$trackerStates[$day % 8])], range(0, 29))"
            :start="__('ds_styleguide.data.tracker_start')"
            :end="__('ds_styleguide.data.tracker_end')"
            legend />
    </x-ui.styleguide.specimen>

    {{-- Yükleniyor ve hata --}}
    <x-ui.styleguide.specimen id="data_states" :names="['table.loading', 'table.error', 'list.loading', 'list.error']" :title="__('ds_styleguide.groups.data.data_states')" :description="__('ds_styleguide.notes.data_states')" layout="stack">
        <x-ui.table busy :label="__('ds_styleguide.data.table_loading')">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.data.col_name') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.data.col_status') }}</x-ui.table.head>
                    <x-ui.table.head numeric>{{ __('ds_styleguide.data.col_amount') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                <x-ui.table.loading :columns="3" :rows="3" />
            </x-ui.table.body>
        </x-ui.table>
        <x-ui.table :label="__('ds_styleguide.data.table_error')">
            <x-ui.table.body>
                <x-ui.table.error :colspan="3" href="#data_states" />
            </x-ui.table.body>
        </x-ui.table>
        <x-ui.list.loading :rows="3" />
        <x-ui.list.error href="#data_states" />
    </x-ui.styleguide.specimen>

    {{-- Uyarı --}}
    <x-ui.styleguide.specimen id="alerts" :names="['alert']" :title="__('ds_styleguide.groups.data.alerts')" :description="__('ds_styleguide.notes.alerts')" layout="stack">
        @foreach (['default', 'info', 'success', 'warning', 'destructive'] as $variant)
            <x-ui.alert :variant="$variant" :title="__('ds_styleguide.data.alert_title')" :dismissible="$loop->last">{{ __('ds_styleguide.s.text') }}</x-ui.alert>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Vurgu kutusu --}}
    <x-ui.styleguide.specimen id="callouts" :names="['callout']" :title="__('ds_styleguide.groups.data.callouts')" :description="__('ds_styleguide.notes.callouts')" layout="grid">
        @foreach (['default', 'info', 'success', 'warning', 'destructive'] as $variant)
            <x-ui.callout :variant="$variant" :title="__('ds_styleguide.data.alert_title')">{{ __('ds_styleguide.s.text') }}</x-ui.callout>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Kod bloğu --}}
    <x-ui.styleguide.specimen id="code" :names="['code-block']" :title="__('ds_styleguide.groups.data.code')" :description="__('ds_styleguide.notes.code')">
        <x-ui.code-block :code="$codeSample" language="blade" title="button.blade.php" />
    </x-ui.styleguide.specimen>

    {{-- Alıntı --}}
    <x-ui.styleguide.specimen id="quote" :names="['quote']" :title="__('ds_styleguide.groups.data.quote')" :description="__('ds_styleguide.notes.quote')" layout="grid">
        @foreach (['default', 'card', 'plain'] as $variant)
            <x-ui.quote :variant="$variant" :author="$people[$loop->index]" :role="__('ds_styleguide.data.quote_role')">{{ __('ds_styleguide.data.quote_text') }}</x-ui.quote>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- İçindekiler --}}
    <x-ui.styleguide.specimen id="toc" :names="['table-of-contents']" :title="__('ds_styleguide.groups.data.toc')" :description="__('ds_styleguide.notes.toc')" layout="grid">
        <x-ui.table-of-contents :items="$toc" :title="__('ds_styleguide.groups.data.toc')" />
        <x-ui.table-of-contents :items="$toc" variant="rail" collapsible :title="__('ds_styleguide.data.toc_rail')" />
    </x-ui.styleguide.specimen>

    {{-- Etiket listesi --}}
    <x-ui.styleguide.specimen id="tags" :names="['tag-list', 'tag-list.item']" :title="__('ds_styleguide.groups.data.tags')" :description="__('ds_styleguide.notes.tags')" layout="stack">
        <x-ui.tag-list :items="[['label' => $options[0], 'href' => '#tags', 'count' => 12], ['label' => $options[1], 'href' => '#tags', 'count' => 4], $options[2]]" />
        <x-ui.tag-list variant="outline" size="sm" :items="$options" />
        <x-ui.tag-list variant="plain" :items="$options" />
        <x-ui.tag-list variant="outline">
            <x-ui.tag-list.item href="#tags" :count="7">{{ $options[0] }}</x-ui.tag-list.item>
        </x-ui.tag-list>
    </x-ui.styleguide.specimen>
@endsection
