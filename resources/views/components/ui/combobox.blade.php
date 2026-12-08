{{--
    Combobox: aranabilir select menu (yazarak filtreleme). <x-ui.select-menu searchable> kısayoludur; props aynıdır.
    Kapsam: değer her zaman listeden seçilir; serbest metin, çoklu seçim ve sunucudan öneri YOKTUR (APG'deki düzenlenebilir combobox değildir).
    Odak modeli: ok tuşlarında odak listeye taşınır (`aria-activedescendant` listede); karar: tetikleyici `combobox` rolü yerel `select` davranışıyla uyumludur.
    Kullanım:  <x-ui.combobox id="sehir" name="sehir" :options="$sehirler" value="34" />
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'options' => [],
    'disabledValues' => [],
    'placeholder' => null,
    'size' => 'md',
    'invalid' => false,
    'disabled' => false,
    'required' => false,
])

<x-ui.select-menu
    :name="$name"
    :id="$id"
    :value="$value"
    :options="$options"
    :disabled-values="$disabledValues"
    :placeholder="$placeholder"
    :size="$size"
    :invalid="$invalid"
    :disabled="$disabled"
    :required="$required"
    searchable
    {{ $attributes }}
>{{ $slot }}</x-ui.select-menu>
