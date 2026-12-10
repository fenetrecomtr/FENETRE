{{--
    Tek bileşen ailesinin sayfası: ne zaman kullanılır, yap/yapma, ilgili bileşenler, anatomi (parçalar, yuvalar, kullandığı token'lar),
    canlı örnekler ve her üyenin sözleşmesi. Dar ekranda içindekiler sayfanın başında açılır liste olur; sayfa sonunda önceki/sonraki bileşen vardır.
--}}
@extends('ds.styleguide.shell')

@use('App\Support\DesignSystem\ComponentManifest')

@section('title', $title.' · '.__('ds_styleguide.title'))

@php
    $slots = array_values(array_unique(array_merge(...array_map(fn (array $member): array => $member['contract']->slots, $members))));
    $parts = array_slice($members, 1);
    $hasTokens = $tokens['component'] !== [] || $tokens['semantic'] !== [] || $tokens['primitive'] !== [];
    $memberId = fn (string $name): string => 'component-'.\Illuminate\Support\Str::slug($name);
    $toc = [
        ['id' => 'overview', 'label' => __('ds_catalog.page.overview'), 'level' => 2],
        ['id' => 'snippet', 'label' => __('ds_catalog.page.snippet'), 'level' => 2],
        ['id' => 'anatomy', 'label' => __('ds_catalog.page.anatomy'), 'level' => 2],
        ['id' => 'examples', 'label' => __('ds_catalog.page.examples'), 'level' => 2],
        ...array_map(fn (array $member): array => ['id' => $memberId($member['contract']->name), 'label' => $member['contract']->name, 'level' => 2], $members),
    ];
    $unused = max(array_map(fn (array $member): int => $member['files'], $members)) === 0;
@endphp

@section('page')
    <x-ui.page-header
        :title="$title"
        :description="$use"
        :eyebrow="__('ds_catalog.categories.'.$category)"
        :breadcrumbs="[
            ['label' => __('ds_styleguide.title'), 'href' => route('design-system.index', $langQuery)],
            ['label' => __('ds_catalog.components.title'), 'href' => route('design-system.components', $langQuery)],
            ['label' => $title],
        ]"
    />

    <p class="sg-names">
        <x-ui.styleguide.status :status="$members[0]['contract']->status" />
        @if ($unused)
            <x-ui.badge size="sm" variant="outline">{{ __('ds_catalog.page.unused') }}</x-ui.badge>
        @endif
        <code class="sg-code">&lt;{{ $code }}&gt;</code>
        <span class="sg-meta">{{ __('ds_catalog.page.version', ['version' => ComponentManifest::VERSION]) }}</span>
    </p>

    <x-ui.styleguide.toc-inline :items="$toc" />

    <section id="overview" class="sg-specimen" aria-labelledby="overview-title">
        <x-ui.heading level="2" size="lg" id="overview-title">{{ __('ds_catalog.page.overview') }}</x-ui.heading>

        <div class="sg-verdicts">
            <div class="sg-verdict" data-kind="do">
                <p class="sg-verdict-head"><x-ui.icon name="check-circle" size="sm" />{{ __('ds_catalog.page.do') }}</p>
                <p>{{ $do }}</p>
            </div>
            <div class="sg-verdict" data-kind="dont">
                <p class="sg-verdict-head"><x-ui.icon name="x-circle" size="sm" />{{ __('ds_catalog.page.dont') }}</p>
                <p>{{ $dont }}</p>
            </div>
        </div>

        <x-ui.description-list variant="divided">
            @if ($avoid !== null)
                <x-ui.description-list.item :term="__('ds_catalog.page.avoid')">
                    {{ $avoid }}
                    <span class="sg-names">
                        @foreach ($alternatives as $alternative)
                            <a class="sg-code sg-name" href="{{ route('design-system.component', ['family' => $alternative['slug'], ...$langQuery]) }}">&lt;{{ $alternative['name'] }}&gt;</a>
                        @endforeach
                    </span>
                </x-ui.description-list.item>
            @endif
            @if ($related !== [])
                <x-ui.description-list.item :term="__('ds_catalog.page.related')">
                    <span class="sg-names">
                        @foreach ($related as $item)
                            <a class="sg-code sg-name" href="{{ route('design-system.component', ['family' => $item['slug'], ...$langQuery]) }}" title="{{ $item['name'] }}">&lt;{{ $item['code'] }}&gt;</a>
                        @endforeach
                    </span>
                </x-ui.description-list.item>
            @endif
        </x-ui.description-list>
    </section>

    @if ($snippet !== null)
        <section id="snippet" class="sg-specimen" aria-labelledby="snippet-title">
            <x-ui.heading level="2" size="lg" id="snippet-title">{{ __('ds_catalog.page.snippet') }}</x-ui.heading>
            <x-ui.text tone="muted" class="sg-description">{{ __('ds_catalog.page.snippet_lead') }}</x-ui.text>
            <x-ui.code-block :code="$snippet['code']" language="blade" />
            @if ($snippet['html'] === null)
                <x-ui.link :href="route('design-system.component', ['family' => $slug, 'view' => 'usage', ...$langQuery])" hit>{{ __('ds_catalog.page.snippet_open') }}</x-ui.link>
            @else
                <div class="sg-stage" data-layout="stack" data-sg-snippet="{{ $family }}">{!! $snippet['html'] !!}</div>
            @endif
        </section>
    @endif

    <section id="anatomy" class="sg-specimen" aria-labelledby="anatomy-title">
        <x-ui.heading level="2" size="lg" id="anatomy-title">{{ __('ds_catalog.page.anatomy') }}</x-ui.heading>

        @if ($anatomy !== null)
            <x-ui.heading level="3" size="base" class="sg-subtitle">{{ __('ds_catalog.page.anatomy_named') }}</x-ui.heading>
            <x-ui.list marker="decimal" class="ui-measure">
                @foreach ($anatomy as $part)
                    <x-ui.list.item><strong>{{ $part['term'] }}</strong>: {{ $part['text'] }}</x-ui.list.item>
                @endforeach
            </x-ui.list>
        @endif

        @if ($parts === [] && $slots === [] && $anatomy === null)
            <x-ui.text tone="muted">{{ __('ds_catalog.page.anatomy_none') }}</x-ui.text>
        @elseif ($parts !== [] || $slots !== [])
            <x-ui.description-list variant="divided">
                @foreach ($parts as $part)
                    <x-ui.description-list.item :term="$part['contract']->name">{{ $part['contract']->accessibility() }}</x-ui.description-list.item>
                @endforeach
                @foreach ($slots as $slotName)
                    <x-ui.description-list.item :term="__('ds_catalog.page.anatomy_slots').': '.$slotName">{{ __('ds_catalog.slots.'.$slotName) }}</x-ui.description-list.item>
                @endforeach
            </x-ui.description-list>
        @endif

        <x-ui.heading level="3" size="base" class="sg-subtitle">{{ __('ds_catalog.page.tokens') }}</x-ui.heading>
        @if ($hasTokens)
            <x-ui.text variant="small" tone="muted" class="sg-description">{{ __('ds_catalog.page.tokens_lead') }}</x-ui.text>
            <x-ui.description-list variant="divided" size="sm">
                @foreach (['component', 'semantic', 'primitive'] as $layer)
                    @if ($tokens[$layer] !== [])
                        <x-ui.description-list.item :term="__('ds_catalog.page.tokens_'.$layer).' ('.count($tokens[$layer]).')'">
                            <span class="sg-names">
                                @foreach ($tokens[$layer] as $token)
                                    <code class="sg-code">--{{ $token }}</code>
                                @endforeach
                            </span>
                        </x-ui.description-list.item>
                    @endif
                @endforeach
            </x-ui.description-list>
        @else
            <x-ui.text variant="small" tone="muted">{{ __('ds_catalog.page.tokens_none') }}</x-ui.text>
        @endif
    </section>

    <div id="examples" class="sg-examples">
        <x-ui.heading level="2" size="lg">{{ __('ds_catalog.page.examples') }}</x-ui.heading>
        @forelse ($examples as $example)
            {!! $example['html'] !!}
        @empty
            <x-ui.text tone="muted">{{ __($snippet !== null ? 'ds_catalog.page.examples_snippet' : 'ds_catalog.page.examples_none') }}</x-ui.text>
        @endforelse
    </div>

    @foreach ($members as $member)
        <x-ui.styleguide.member :contract="$member['contract']" :files="$member['files']" :matrix="$member['matrix']" :states="$member['states']" :accessibility="$accessibility[$member['contract']->name] ?? null" />
    @endforeach

    <nav class="sg-family-nav" aria-label="{{ __('ds_catalog.page.family_nav') }}">
        @if ($previous !== null)
            <x-ui.link :href="route('design-system.component', ['family' => $previous['slug'], ...$langQuery])" hit rel="prev"><x-ui.icon name="arrow-left" size="sm" />{{ __('ds_catalog.page.previous') }}: {{ $previous['name'] }}</x-ui.link>
        @endif
        @if ($next !== null)
            <x-ui.link :href="route('design-system.component', ['family' => $next['slug'], ...$langQuery])" hit rel="next" class="sg-family-next">{{ __('ds_catalog.page.next') }}: {{ $next['name'] }}<x-ui.icon name="arrow-right" size="sm" /></x-ui.link>
        @endif
    </nav>
@endsection
