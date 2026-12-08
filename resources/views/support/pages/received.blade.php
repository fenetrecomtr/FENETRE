{{--
    "Talebiniz alındı": sayfa kişisel veri taşımaz; geçerli bir başvuru kimliği varsa yalnız talep numarası gösterilir.
    Veri: $number (string|null), $rejected (reddedilen ek açıklamaları).
--}}
@extends('support.layouts.app')

@section('content')
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        <div class="ui-measure">
            @if ($number)
                <x-ui.card variant="outline">
                    <x-ui.card.content>
                        <x-ui.stat :label="__('site_support_status.support.received.reference')" :value="$number" />
                    </x-ui.card.content>
                </x-ui.card>
            @endif

            @if ($rejected !== [])
                <x-ui.alert variant="warning" :title="__('site_support_status.support.received.rejected.title')">
                    <div class="ui-stack" data-gap="xs">
                        <x-ui.text>{{ __('site_support_status.support.received.rejected.description') }}</x-ui.text>
                        <x-ui.list marker="disc" size="sm">
                            @foreach ($rejected as $line)
                                <x-ui.list.item>{{ $line }}</x-ui.list.item>
                            @endforeach
                        </x-ui.list>
                    </div>
                </x-ui.alert>
            @endif

            <section class="ui-stack" data-gap="sm" aria-labelledby="support-next-title">
                <x-ui.heading level="2" size="lg" id="support-next-title">{{ __('site_support_status.support.received.next.title') }}</x-ui.heading>
                <x-ui.timeline variant="icon">
                    <x-ui.timeline.item :title="__('site_support_status.support.received.next.steps.confirm.title')" :description="__('site_support_status.support.received.next.steps.confirm.description')" icon="envelope" />
                    <x-ui.timeline.item :title="__('site_support_status.support.received.next.steps.review.title')" :description="__('site_support_status.support.received.next.steps.review.description')" icon="eye" />
                    <x-ui.timeline.item :title="__('site_support_status.support.received.next.steps.reply.title')" :description="__('site_support_status.support.received.next.steps.reply.description')" icon="chat-bubble-left-right" />
                </x-ui.timeline>
            </section>

            <div class="ui-actions">
                <x-ui.button :href="route('support.portal.home')" variant="outline" icon="arrow-left">{{ __('site_support_status.support.received.back') }}</x-ui.button>
            </div>
        </div>
    </div>
@endsection
