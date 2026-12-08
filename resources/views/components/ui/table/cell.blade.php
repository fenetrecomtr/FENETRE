{{--
    Tablo hücresi. Props: align (start|center|end), header (true ise satır başlığı: th scope=row),
    label (stack kipinde dar ekranda hücrenin yanında görünen sütun adı), numeric (rakamlar sağa hizalı, sabit genişlikli),
    truncate (uzun tek satırlık değeri sütun üst sınırında "…" ile keser; tam metin `title` ile verilmelidir).
    İçerik tek bir `ui-table-value` kabına sarılır: stack kipinde birden çok düğümlü içerik (metin + bağlantı + rozet) tek değer olarak hizalanır.
--}}
@use('App\Support\DesignSystem\DataVariants')

@aware(['responsive' => 'scroll'])

@props([
    'align' => 'start',
    'header' => false,
    'label' => null,
    'numeric' => false,
    'truncate' => false,
])

@php
    $align = $numeric ? 'end' : DataVariants::option('table.cell.align', $align);
    $tag = $header ? 'th' : 'td';
@endphp

<{{ $tag }} @if ($header) scope="row" @endif @if ($responsive === 'stack') role="{{ $header ? 'rowheader' : 'cell' }}" @endif {{ $attributes->merge(['class' => 'ui-table-cell', 'data-align' => $align, 'data-numeric' => $numeric ? 'true' : null, 'data-truncate' => $truncate ? 'true' : null, 'data-label' => $label]) }}><span class="ui-table-value">{{ $slot }}</span></{{ $tag }}>
