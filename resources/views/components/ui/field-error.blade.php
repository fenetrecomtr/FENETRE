{{--
    Alan hata satırı: ikon + ekran okuyucu ön eki + ileti. `x-ui.field` içindeki hata ile aynı işaretleme; alan sarmalayıcısı
    olmayan denetimler (onay kutusu, puan grubu) için ayrı kullanılır.
    Kullanım: <x-ui.field-error id="alan-error">İleti</x-ui.field-error>
--}}
@props([
    'id' => null,
])

<p {{ $attributes->class(['ui-field-error']) }} @if ($id) id="{{ $id }}" @endif>
    <x-ui.icon name="exclamation-circle" size="sm" />
    <span><span class="ui-sr-only">{{ __('ds_primitives.error_prefix') }}</span> {{ $slot }}</span>
</p>
