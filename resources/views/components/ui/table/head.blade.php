{{--
    Sütun başlığı (th scope=col). Props: align (start|center|end), numeric (sayı sütunu: sona hizalar; hücrelerde `numeric` ya da `align="end"` ile eşleşir)
    Sıralama: `sort` verilirse başlık sıralanabilir; `href` sıralamayı uygulayan sunucu adresidir (JS'siz çalışır).
            sort  none (sıralı değil) | asc | desc ; null = sıralanamaz sütun. Sıralı durumu `aria-sort` bildirir; ek metin yalnız sıralanmamış sütunda ("Sırala: ...") yazılır.
            href  tıklanınca gidilecek adres (genelde yön değiştiren sorgu dizgesi)
--}}
@use('App\Support\DesignSystem\DataVariants')

@aware(['responsive' => 'scroll'])

@props([
    'align' => 'start',
    'numeric' => false,
    'sort' => null,
    'href' => null,
])

@php
    $align = $numeric ? 'end' : DataVariants::option('table.head.align', $align);
    $sortable = $sort !== null && filled($href);
    $ariaSort = ['asc' => 'ascending', 'desc' => 'descending'][(string) $sort] ?? 'none';
    $icon = ['asc' => 'chevron-up', 'desc' => 'chevron-down'][(string) $sort] ?? 'chevron-up-down';
    $column = \App\Support\DesignSystem\PlainText::of($slot);
@endphp

<th scope="col" @if ($responsive === 'stack') role="columnheader" @endif {{ $attributes->merge(['class' => 'ui-table-head', 'data-align' => $align, 'data-sort' => $sortable ? $sort : null, 'aria-sort' => $sortable ? $ariaSort : null]) }}>
    @if ($sortable)
        <a class="ui-table-sort hit-area press" href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}">
            <span>{{ $slot }}</span>
            <x-ui.icon :name="$icon" size="sm" />
            @if ($ariaSort === 'none')
                <span class="ui-sr-only">{{ __('ds_data.sort_by', ['column' => $column]) }}</span>
            @endif
        </a>
    @else
        {{ $slot }}
    @endif
</th>
