{{--
    Dış bağlantı notu: bağlantının yeni sekmede açıldığını bildirir (görünür ikon isteğe bağlı + ekran okuyucu notu).
    Bağlantı içeriğinin SONUNA yerleştirilir; `x-ui.anchor` ve `x-ui.button` aynı işaretlemeyi buradan alır.
    Props: icon  true ise "dışarı aç" ikonu da çizilir (yalnız metin bağlantılarında; düğmelerde ikon istenmez).
--}}
@props(['icon' => false])

@if ($icon)
    <x-ui.icon name="arrow-top-right-on-square" size="sm" />
@endif
<span class="ui-sr-only">({{ __('ds.opens_in_new_tab') }})</span>
