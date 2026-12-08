{{--
    Tablo satırı. Props: selected (vurgulanan/seçili satır: zemin + başlangıç çizgisi; `aria-current="true"` işaretlenir).
    `aria-selected` kullanılmaz: salt-okunur tabloda geçerli değildir (yalnız `grid`/`treegrid` etkileşimli seçimi için). Satır seçimi
    (onay kutusu, toplu eylem) bu bileşenin kapsamı dışındadır; gerekirse satır içinde `x-ui.checkbox` ile kurulur.
--}}
@aware(['responsive' => 'scroll'])

@props(['selected' => false])

<tr {{ $attributes->merge(['class' => 'ui-table-row', 'data-state' => $selected ? 'selected' : null, 'aria-current' => $selected ? 'true' : null, 'role' => $responsive === 'stack' ? 'row' : null]) }}>{{ $slot }}</tr>
