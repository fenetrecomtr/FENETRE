{{--
    Sipariş kartı: sipariş bilgileri ve tutar özeti. Ödeme bağlantısı ve sonuç sayfaları ortak kullanır.
    Veri: $order, $summary (`CheckoutSummary`).
--}}
<aside class="ui-split-aside" data-sticky aria-labelledby="checkout-order-title">
    <x-ui.card>
        <x-ui.card.header>
            <x-ui.card.title as="h2" id="checkout-order-title">{{ __('site_checkout.sections.order') }}</x-ui.card.title>
        </x-ui.card.header>
        <x-ui.card.content class="ui-stack">
            <x-ui.description-list variant="divided" size="sm">
                <x-ui.description-list.item :term="__('site_checkout.order.number')">{{ $order->number }}</x-ui.description-list.item>
                @if ($order->placed_at)
                    <x-ui.description-list.item :term="__('site_checkout.order.date')">{{ $order->placed_at->isoFormat('LL') }}</x-ui.description-list.item>
                @endif
                @if (filled($order->bill_name))
                    <x-ui.description-list.item :term="__('site_checkout.order.buyer')">{{ $order->bill_name }}</x-ui.description-list.item>
                @endif
                @if (filled($order->bill_email))
                    <x-ui.description-list.item :term="__('site_checkout.order.email')">{{ $order->bill_email }}</x-ui.description-list.item>
                @endif
            </x-ui.description-list>

            @include('billing.checkout.partials.totals', ['summary' => $summary])
        </x-ui.card.content>
    </x-ui.card>
</aside>
