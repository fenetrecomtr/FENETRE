{{--
    Marka işareti: logo görseli varsa görsel, yoksa marka adı metni. Üst çubuk, alt bilgi ve müşteri alanı aynı kalıbı kullanır.
    Kullanım: <x-ui.brand :name="$brand['name']" :logo="$brand['logo']" />
    Props: name        marka adı (zorunlu; panelden gelir, sabit yazılmaz)
           logo        logo adresi (yoksa ad metni basılır)
           decorative  true: görselin alt metni boştur (bağlantının kendisi `aria-label` ile adlanmıştır, ad ikinci kez okunmaz)
    Boyut ve yerleşim kapsayıcıdan gelir (`ui-header-brand`, `ui-footer-logo`); bu bileşen yalnız işaretlemedir.
--}}
@props(['name', 'logo' => null, 'decorative' => false])

@if (filled($logo))
    <img src="{{ $logo }}" alt="{{ $decorative ? '' : $name }}" decoding="async">
@else
    <span>{{ $name }}</span>
@endif
