{{-- PWA <head> parçası (yönetim paneli): manifest, tema rengi, platform metaları, ikonlar, istemci yapılandırması. --}}
@php($pwa = app(\App\Support\Pwa\HeadData::class)->for(\App\Support\Pwa\PwaSurface::Admin))
@include('pwa.head', ['pwa' => $pwa])
