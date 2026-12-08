{{--
    Abonelik: plan, dönem, sonraki fatura, ödeme yöntemi; plan değiştirme, dönem sonunda iptal ve vazgeçme.
    Veri: $customer, $account, $subscriptions (canlı abonelik kartları), $ended (bitmiş abonelik özetleri).
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.subscription.title')" :description="__('site_customer_area.subscription.intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        {{-- Plan değiştirme formu her abonelik kartında vardır; özet bağlantısı ilk kartın seçicisine gider. --}}
        @include('billing.portal.partials.flash', ['errorFields' => $subscriptions === [] ? [] : ['plan' => 'plan-'.$subscriptions[0]['id']]])

        @if ($subscriptions === [] && $ended === [])
            <x-ui.empty-state variant="dashed" as="h2" icon="credit-card" :title="__('site_customer_area.subscription.empty_title')" :description="__('site_customer_area.subscription.empty_text')" />
        @endif

        @foreach ($subscriptions as $subscription)
            @include('billing.portal.partials.subscription-card', ['subscription' => $subscription])
        @endforeach

        @if ($ended !== [])
            <section class="ui-stack" data-gap="sm" aria-labelledby="account-ended">
                <x-ui.heading level="2" size="lg" id="account-ended">{{ __('site_customer_area.subscription.ended') }}</x-ui.heading>
                <x-ui.list variant="boxed" size="sm">
                    @foreach ($ended as $item)
                        <x-ui.list.item :title="$item['plan']" :description="$item['ended'] ? __('site_customer_area.subscription.ended_on', ['date' => $item['ended']]) : null">
                            <x-slot:trailing>
                                <x-ui.badge size="sm" :variant="$item['status']['variant']">{{ $item['status']['label'] }}</x-ui.badge>
                            </x-slot:trailing>
                        </x-ui.list.item>
                    @endforeach
                </x-ui.list>
            </section>
        @endif
    </div>
@endsection
