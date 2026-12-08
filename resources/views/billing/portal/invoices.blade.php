{{--
    Faturalar: kesilmiş belgeler (fatura ve kredi notu), durum ve imzalı PDF indirme.
    Veri: $customer, $account, $pages (`PortalInvoiceRows::page()` sayfalayıcısı).
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.invoices.title')" :description="__('site_customer_area.invoices.intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        @include('billing.portal.partials.flash')

        @if ($pages->total() === 0)
            <x-ui.empty-state variant="dashed" as="h2" icon="document-text" :title="__('site_customer_area.invoices.empty_title')" :description="__('site_customer_area.invoices.empty_text')" />
        @else
            @include('billing.portal.partials.invoice-table', ['invoices' => $pages->items()])
            <x-ui.pagination :paginator="$pages" />
        @endif
    </div>
@endsection
