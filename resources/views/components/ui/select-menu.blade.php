{{--
    Select menu: gerçek <select> üzerine kurulu özel seçim listesi (aranabilir kipi dahil).
    JS'siz: yerel <select> görünür ve tam çalışır (mobilde sistem seçicisi). JS ile: <select> gizlenir ve form değeri
    yine ondan okunur; yerine erişilebilir bir combobox + listbox gelir (ok tuşları, Home/End, harfle arama, Esc; kapalıyken
    harf, Home ve End açıp eşleşir). Tetikleyicinin adı yalnız etikettir; yardım/hata bağı, zorunluluk ve geçersizlik kaynak
    <select>'ten yansır, yerel doğrulama iletisi alan hatası olarak yazılır ve Livewire yeniden çiziminde bileşen kendini kurar.
    Kullanım:  <x-ui.select-menu id="ulke" name="ulke" :options="['tr' => 'Türkiye', 'de' => 'Almanya']" value="tr" searchable />
               <x-ui.select-menu name="plan"><option value="a">A</option><optgroup label="Grup">...</optgroup></x-ui.select-menu>
    Props:     name, id (label for= ile bağlanır), value (seçili değer)
               options        değer => etiket dizisi; iç içe dizi (etiket => [değer => etiket]) optgroup olur; ek olarak slot'a ham <option> yazılabilir
               disabledValues devre dışı seçeneklerin değerleri
               placeholder    boş değerli ilk seçenek metni; false ise eklenmez (varsayılan: ortak "Seçiniz" metni)
               searchable     true ise listede arama alanı çıkar (combobox)
               size           sm | md | lg; invalid: hata durumu; disabled; required
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'options' => [],
    'disabledValues' => [],
    'placeholder' => null,
    'searchable' => false,
    'size' => 'md',
    'invalid' => false,
    'disabled' => false,
    'required' => false,
])

@php
    // Otomatik kimlik yalnız güvenli adlardan türetilir; `items[]` gibi köşeli parantezli adlar kimlik üretmez.
    $id ??= ($name !== null && preg_match('/^[A-Za-z][\w-]*$/', (string) $name) === 1) ? $name : null;
    $size = \App\Support\DesignSystem\OverlayStyle::selectMenu()->size($size);
    $placeholderText = $placeholder === false ? null : ($placeholder ?? __('ds_overlays.select_placeholder'));
    $selected = (string) ($value ?? '');
    // PHP dizi anahtarları tamsayıya dönüştüğünden karşılaştırma dizge üzerinden yapılır ('34' ile 34 aynı seçenektir).
    $disabledValues = array_map('strval', (array) $disabledValues);
@endphp

<div {{ $attributes->class(['ui-select-menu'])->only('class') }}
    data-size="{{ $size }}"
    data-searchable="{{ $searchable ? 'true' : 'false' }}"
    data-placeholder="{{ $placeholderText ?? '' }}"
    data-search-placeholder="{{ __('ds_overlays.select_search') }}"
    data-empty-label="{{ __('ds_overlays.select_empty') }}"
    x-data="uiSelect"
>
    <x-ui.select
        :id="$id"
        :name="$name"
        :size="$size"
        :invalid="$invalid"
        :placeholder="$placeholderText"
        :disabled="$disabled"
        :required="$required"
        {{ $attributes->except('class') }}
        class="ui-select-native"
    >
        @foreach ($options as $key => $label)
            @if (is_array($label))
                <optgroup label="{{ $key }}">
                    @foreach ($label as $innerKey => $innerLabel)
                        <option value="{{ $innerKey }}" @selected((string) $innerKey === $selected) @disabled(in_array((string) $innerKey, $disabledValues, true))>{{ $innerLabel }}</option>
                    @endforeach
                </optgroup>
            @else
                <option value="{{ $key }}" @selected((string) $key === $selected) @disabled(in_array((string) $key, $disabledValues, true))>{{ $label }}</option>
            @endif
        @endforeach
        {{ $slot }}
    </x-ui.select>

    {{-- Seçili seçenek işareti: JS listeyi kurarken bu şablondan kopyalar (tek ikon yolu: Heroicons). --}}
    <template data-ui-select-check><x-ui.icon name="check" size="sm" /></template>
    {{-- Yerel doğrulama iletisi alan hatası biçiminde yazılır (JS kopyalar). --}}
    <template data-ui-select-error><x-ui.field-error data-ui-select-client><span data-ui-select-message></span></x-ui.field-error></template>
</div>
