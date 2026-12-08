{{--
    Halka açık durum sayfası: genel durum, özet şeridi, bileşen grupları (90 günlük çubuklar), açık olaylar ve bakımlar, geçmiş
    olaylar, abonelik formu. Veri `StatusPagePresenter::summary()`dan gelir; şablonda hesap ya da eşik yoktur.
    Değişkenler: $overall, $headline, $updated, $strip, $groups, $active, $recent, $maintenance, $recentDays, $historyDays.
--}}
@extends('status.layouts.app')

@section('content')
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" />

    <div class="ui-page-body">
        <x-ui.alert :variant="$overall['variant']" :icon="$overall['icon']" :title="$overall['label']">
            {{ $headline }}
            <x-ui.text as="span" variant="small" tone="muted" class="status-overall-meta">{{ __('site_support_status.status.updated', ['time' => $updated['label']]) }}</x-ui.text>
        </x-ui.alert>

        @include('status.partials.summary-strip', ['strip' => $strip])

        @if ($maintenance !== [])
            <section class="ui-stack" data-gap="sm" aria-labelledby="status-maintenance-title">
                <x-ui.heading level="2" size="lg" id="status-maintenance-title">{{ __('site_support_status.status.maintenance.title') }}</x-ui.heading>
                @foreach ($maintenance as $window)
                    <x-ui.callout variant="info" icon="wrench-screwdriver" :title="$window['active'] ? __('site_support_status.status.maintenance.active') : __('site_support_status.status.maintenance.upcoming')">
                        <x-ui.text>{{ $window['message'] }}</x-ui.text>
                        <x-ui.text variant="small" tone="muted">
                            <time datetime="{{ $window['start']['iso'] }}">{{ $window['start']['label'] }}</time>
                            <span aria-hidden="true">–</span>
                            <time datetime="{{ $window['end']['iso'] }}">{{ $window['end']['label'] }}</time>
                        </x-ui.text>
                    </x-ui.callout>
                @endforeach
            </section>
        @endif

        <section class="ui-stack" data-gap="sm" aria-labelledby="status-active-title">
            <x-ui.heading level="2" size="lg" id="status-active-title">{{ __('site_support_status.status.incidents.active.title') }}</x-ui.heading>
            @forelse ($active as $incident)
                @include('status.partials.incident-card', ['incident' => $incident])
            @empty
                <x-ui.empty-state variant="dashed" size="sm" icon="check-circle" as="p" :title="__('site_support_status.status.incidents.active.none')" />
            @endforelse
        </section>

        <section class="ui-stack" data-gap="sm" aria-labelledby="status-components-title">
            <x-ui.heading level="2" size="lg" id="status-components-title">{{ __('site_support_status.status.components.title') }}</x-ui.heading>

            @foreach ($groups as $group)
                <x-ui.card variant="outline" as="section" :aria-labelledby="'status-group-'.$group['key']">
                    <x-ui.card.header>
                        <x-ui.card.title as="h3" :id="'status-group-'.$group['key']">{{ $group['name'] }}</x-ui.card.title>
                        {{-- Rozet kendi kabında: başlık satırı genişlese de rozet içeriği kadar kalır. --}}
                        <div class="status-incident-badges">
                            @include('status.partials.badge', ['status' => $group['status']])
                        </div>
                    </x-ui.card.header>
                    <x-ui.card.content>
                        <ul class="ui-stack">
                            @foreach ($group['components'] as $service)
                                <li class="ui-stack" data-gap="xs" @unless ($loop->last) data-rule="bottom" @endunless>
                                    <div class="status-component-head">
                                        <div class="ui-stack" data-gap="xs">
                                            <x-ui.heading level="4" size="base">{{ $service['name'] }}</x-ui.heading>
                                            @if ($service['description'])
                                                <x-ui.text variant="small" tone="muted">{{ $service['description'] }}</x-ui.text>
                                            @endif
                                        </div>
                                        <div class="status-component-state">
                                            @include('status.partials.badge', ['status' => $service['status']])
                                            <x-ui.text as="span" variant="small" tone="muted">{{ $service['uptime'] ?? __('site_support_status.status.components.no_data') }}</x-ui.text>
                                        </div>
                                    </div>
                                    @include('status.partials.day-bars', ['service' => $service, 'historyDays' => $historyDays])
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card.content>
                </x-ui.card>
            @endforeach
        </section>

        <section class="ui-stack" data-gap="sm" aria-labelledby="status-recent-title">
            <x-ui.heading level="2" size="lg" id="status-recent-title">{{ __('site_support_status.status.incidents.recent.title') }}</x-ui.heading>
            @forelse ($recent as $incident)
                @include('status.partials.incident-card', ['incident' => $incident])
            @empty
                <x-ui.empty-state variant="dashed" size="sm" icon="inbox" as="p" :title="__('site_support_status.status.incidents.recent.none', ['days' => $recentDays])" />
            @endforelse
        </section>

        <section class="ui-stack" data-gap="sm" aria-labelledby="status-subscribe-title">
            <x-ui.card variant="muted">
                <x-ui.card.header>
                    <x-ui.card.title as="h2" id="status-subscribe-title">{{ __('site_support_status.status.subscribe.title') }}</x-ui.card.title>
                    <x-ui.card.description>{{ __('site_support_status.status.subscribe.description') }}</x-ui.card.description>
                </x-ui.card.header>
                <x-ui.card.content>
                    {{-- Oturumsuz sayfa: CSRF jetonu yoktur; koruma bal tuzağı, hız sınırı ve çift onaydır. --}}
                    <div class="ui-measure">
                        <x-ui.form :csrf="false" layout="inline" :action="route('status.subscription.store', ['lang' => app()->getLocale()])">
                            <x-ui.field for="status-email" :label="__('site_support_status.status.subscribe.email')" required>
                                <x-ui.input id="status-email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="190" required />
                            </x-ui.field>

                            <x-ui.honeypot name="website" :label="__('site_support_status.status.subscribe.trap')" />

                            <x-ui.button type="submit" icon="bell-alert">{{ __('site_support_status.status.subscribe.submit') }}</x-ui.button>
                        </x-ui.form>
                    </div>
                </x-ui.card.content>
                <x-ui.card.footer class="status-feeds">
                    <x-ui.text as="span" variant="small" tone="muted">{{ __('site_support_status.status.subscribe.feeds') }}</x-ui.text>
                    <x-ui.link :href="route('status.feed.atom', ['lang' => app()->getLocale()])" hit>Atom</x-ui.link>
                    <x-ui.link :href="route('status.feed.rss', ['lang' => app()->getLocale()])" hit>RSS</x-ui.link>
                    <x-ui.link :href="route('status.summary', ['lang' => app()->getLocale()])" hit>JSON</x-ui.link>
                </x-ui.card.footer>
            </x-ui.card>
        </section>
    </div>
@endsection
