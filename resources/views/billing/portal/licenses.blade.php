{{--
    Lisanslar: müşterinin lisans anahtarları, bağlı alan adları, açık modüller, bitiş/yenileme, sürüm ve son kontrol. Salt okunur;
    lisans yönetimi (askıya alma, alan adı bağını kaldırma) yönetim panelindedir.
    Veri: $customer, $account, $licenses (`PortalLicenseCards::for()` çıktısı).
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.licenses.title')" :description="__('site_customer_area.licenses.intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        @include('billing.portal.partials.flash')

        @if ($licenses === [])
            <x-ui.empty-state variant="dashed" as="h2" icon="key" :title="__('site_customer_area.licenses.empty_title')" :description="__('site_customer_area.licenses.empty_text')" />
        @endif

        @foreach ($licenses as $license)
            @include('billing.portal.partials.license-card', ['license' => $license])
        @endforeach
    </div>
@endsection
