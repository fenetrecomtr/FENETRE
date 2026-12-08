{{--
    Olay özeti kartı (özet sayfasında açık ve geçmiş olaylar). Başlık ayrıntı sayfasına bağlanır.
    Değişken: $incident (`StatusPagePresenter` olay dizisi).
--}}
<x-ui.card variant="outline" size="sm" as="article">
    <x-ui.card.header>
        <x-ui.card.title as="h3"><x-ui.link :href="$incident['url']" hit>{{ $incident['title'] }}</x-ui.link></x-ui.card.title>
        <div class="status-incident-badges">
            @include('status.partials.badge', ['status' => $incident['impact']])
            <x-ui.badge variant="outline">{{ $incident['stage'] }}</x-ui.badge>
        </div>
    </x-ui.card.header>
    <x-ui.card.content class="ui-stack" data-gap="xs">
        @if ($incident['latest'])
            <x-ui.text>{{ $incident['latest'] }}</x-ui.text>
        @endif
        <x-ui.text variant="small" tone="muted">
            {{ __('site_support_status.status.incidents.started') }}: <time datetime="{{ $incident['started']['iso'] }}">{{ $incident['started']['label'] }}</time>
            @if ($incident['ended'])
                <span aria-hidden="true">·</span>
                {{ __('site_support_status.status.incidents.resolved') }}: <time datetime="{{ $incident['ended']['iso'] }}">{{ $incident['ended']['label'] }}</time>
            @endif
        </x-ui.text>
    </x-ui.card.content>
</x-ui.card>
