{{--
    Plan değişikliği onayı (betiksiz): ilk gönderim hiçbir şey değiştirmez; değişiklik bu sayfanın onay formuyla uygulanır.
    Yükseltmede şimdi ödenecek tutar sağlayıcıya gitmeden gösterilir.
    Veri: $customer, $subscription (abonelik kimliği), $preview (`PortalSubscriptionService::previewPlanChange`),
    $changed (onaylanan tutar bu arada değişti).
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.plan_confirm.title')" :description="__('site_customer_area.plan_confirm.intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        @include('billing.portal.partials.flash')

        @if ($changed)
            <x-ui.alert variant="warning">{{ __('site_customer_area.plan_confirm.changed') }}</x-ui.alert>
        @endif

        <x-ui.card>
            <x-ui.card.content class="ui-stack" data-gap="sm">
                <x-ui.description-list variant="divided" size="sm">
                    <x-ui.description-list.item :term="__('site_customer_area.plan_confirm.current')">{{ $preview['currentPlan'] }} - {{ $preview['currentAmount'] }}</x-ui.description-list.item>
                    <x-ui.description-list.item :term="__('site_customer_area.plan_confirm.new')">{{ $preview['newPlan'] }} - {{ $preview['newAmount'] }}</x-ui.description-list.item>
                    @if ($preview['upgrade'])
                        <x-ui.description-list.item :term="__('site_customer_area.plan_confirm.due')">{{ $preview['due'] }}</x-ui.description-list.item>
                    @endif
                    <x-ui.description-list.item :term="__('site_customer_area.plan_confirm.effective')">
                        {{ $preview['effective'] ?? __($preview['upgrade'] ? 'site_customer_area.plan_confirm.after_payment' : 'site_customer_area.plan_confirm.immediately') }}
                    </x-ui.description-list.item>
                </x-ui.description-list>

                <x-ui.form layout="plain" :action="$areaUrls->url('plan')" data-account-form class="ui-actions">
                    <input type="hidden" name="subscription" value="{{ $subscription }}">
                    <input type="hidden" name="plan" value="{{ $preview['code'] }}">
                    <input type="hidden" name="expected" value="{{ $preview['expected'] }}">
                    <input type="hidden" name="confirm" value="1">
                    <x-ui.button type="submit" icon="check">{{ __($preview['upgrade'] ? 'site_customer_area.plan_confirm.pay' : 'site_customer_area.plan_confirm.submit') }}</x-ui.button>
                    <x-ui.button variant="outline" icon="arrow-left" :href="$areaUrls->url('subscription')">{{ __('site_customer_area.plan_confirm.back') }}</x-ui.button>
                </x-ui.form>
            </x-ui.card.content>
        </x-ui.card>
    </div>
@endsection
