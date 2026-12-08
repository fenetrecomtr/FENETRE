{{-- İstatistik grubu: stat bileşenlerini ızgarada dizer. Props: columns (2|3|4|5; dar ekranda sütun sayısı azalır — yalnız yerleşim). --}}
@use('App\Support\DesignSystem\DataVariants')

@props(['columns' => 3])

@php
    $columns = (int) DataVariants::option('stat.group.columns', (string) $columns);
@endphp

<div {{ $attributes->merge(['class' => 'ui-stat-group', 'data-columns' => $columns]) }}>{{ $slot }}</div>
