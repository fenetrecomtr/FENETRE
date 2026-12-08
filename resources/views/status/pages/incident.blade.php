{{--
    Olay ayrıntı sayfası: başlık, etki, aşama ve güncelleme zaman çizelgesi (en yeniden eskiye).
    Değişken: $incident (`StatusPagePresenter::incidentDetail()`).
--}}
@extends('status.layouts.app')

@section('content')
    <x-ui.page-header :title="$incident['title']" :breadcrumbs="$crumbs">
        <x-slot:meta>
            @include('status.partials.badge', ['status' => $incident['impact']])
            <x-ui.badge variant="outline">{{ $incident['stage'] }}</x-ui.badge>
        </x-slot:meta>
    </x-ui.page-header>

    <div class="ui-page-body">
        <x-ui.card variant="outline" size="sm">
            <x-ui.card.content>
                <x-ui.description-list variant="inline" size="sm">
                    <x-ui.description-list.item :term="__('site_support_status.status.incidents.started')">
                        <time datetime="{{ $incident['started']['iso'] }}">{{ $incident['started']['label'] }}</time>
                    </x-ui.description-list.item>
                    @if ($incident['ended'])
                        <x-ui.description-list.item :term="__('site_support_status.status.incidents.resolved')">
                            <time datetime="{{ $incident['ended']['iso'] }}">{{ $incident['ended']['label'] }}</time>
                        </x-ui.description-list.item>
                    @endif
                    <x-ui.description-list.item :term="__('site_support_status.status.incidents.impact')">{{ $incident['impact']['label'] }}</x-ui.description-list.item>
                </x-ui.description-list>
            </x-ui.card.content>
        </x-ui.card>

        <section class="ui-stack" data-gap="sm" aria-labelledby="status-updates-title">
            <x-ui.heading level="2" size="lg" id="status-updates-title">{{ __('site_support_status.status.incidents.updates') }}</x-ui.heading>

            @if ($incident['updates'] === [])
                <x-ui.empty-state variant="dashed" size="sm" icon="inbox" as="p" :title="__('site_support_status.status.incidents.no_updates')" />
            @else
                <x-ui.timeline>
                    @foreach ($incident['updates'] as $update)
                        <x-ui.timeline.item :title="$update['kind']" :description="$update['body']" :time="$update['at']['label']" :datetime="$update['at']['iso']" />
                    @endforeach
                </x-ui.timeline>
            @endif
        </section>

        <div>
            <x-ui.button :href="route('status.show', ['lang' => app()->getLocale()])" variant="outline" icon="arrow-left">{{ __('site_support_status.status.incidents.back') }}</x-ui.button>
        </div>
    </div>
@endsection
