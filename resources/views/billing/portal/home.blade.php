{{--
    Genel bakış: lisans ve abonelik özeti, ödeme uyarısı, son faturalar. Salt okunur özet; eylemler ilgili sekmelerdedir.
    Veri: $customer, $account, $licenseCount, $activeLicenseCount, $subscription (kart verisi ya da null), $invoices (son faturalar).
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.home.greeting', ['name' => $customer->name])" :description="__('site_customer_area.home.intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        @include('billing.portal.partials.flash')

        @if ($subscription && $subscription['attention'])
            <x-ui.alert variant="warning" :title="__('site_customer_area.home.payment_attention_title')">
                {{ __('site_customer_area.home.payment_attention') }}
                <x-ui.link :href="$areaUrls->url('subscription')">{{ __('site_customer_area.home.payment_attention_action') }}</x-ui.link>
            </x-ui.alert>
        @endif

        <x-ui.stat.group :columns="3">
            <x-ui.stat variant="card" icon="key" :label="__('site_customer_area.home.licenses')" :value="$licenseCount" :description="trans_choice('site_customer_area.home.licenses_active', $activeLicenseCount, ['count' => $activeLicenseCount])" />

            @if ($subscription)
                <x-ui.stat variant="card" icon="credit-card" :label="__('site_customer_area.home.plan')" :value="$subscription['plan']" :description="$subscription['status']['label']" />
                <x-ui.stat variant="card" icon="calendar-days"
                    :label="$subscription['cancelling'] ? __('site_customer_area.home.ends_on') : __('site_customer_area.home.next_invoice')"
                    :value="($subscription['cancelling'] ? $subscription['periodEnd'] : $subscription['next']) ?? '-'"
                    :description="$subscription['amount'].' / '.$subscription['period']" />
            @else
                <x-ui.stat variant="card" icon="credit-card" :label="__('site_customer_area.home.plan')" :value="__('site_customer_area.home.no_subscription')" />
                <x-ui.stat variant="card" icon="calendar-days" :label="__('site_customer_area.home.next_invoice')" value="-" />
            @endif
        </x-ui.stat.group>

        <section class="ui-stack" data-gap="sm" aria-labelledby="account-recent-invoices">
            <x-ui.section-head id="account-recent-invoices" size="lg" action-align="center" :title="__('site_customer_area.home.recent_invoices')">
                @if ($invoices !== [])
                    <x-slot:action>
                        <x-ui.button size="sm" variant="ghost" icon-trailing="arrow-right" :href="$areaUrls->url('invoices')">{{ __('site_customer_area.home.all_invoices') }}</x-ui.button>
                    </x-slot:action>
                @endif
            </x-ui.section-head>

            @if ($invoices === [])
                <x-ui.empty-state variant="dashed" size="sm" icon="document-text" :title="__('site_customer_area.invoices.empty_title')" :description="__('site_customer_area.invoices.empty_text')" />
            @else
                @include('billing.portal.partials.invoice-table', ['invoices' => $invoices])
            @endif
        </section>
    </div>
@endsection
