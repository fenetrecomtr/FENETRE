{{--
    Çerçeveli hücre ızgarası: kartlar birbirinden boşlukla değil ince çizgilerle ayrılır; ızgara kabın yan boşluğuna taşar ve lg ve üstünde
    sayfa çerçevesinin dikey ray çizgilerine (`ui-page-frame`) oturur. Alt bileşen: cell-grid.cell.
    Kullanım: <x-ui.cell-grid :columns="3"><x-ui.cell-grid.cell>...</x-ui.cell-grid.cell></x-ui.cell-grid>
    Props: columns  2 | 3 | 4 (lg ve üstündeki sütun sayısı; sm'de iki, dar ekranda tek sütun)
    Kural: kap içinde, sayfa gövdesinin doğrudan çocuğu olarak kullanılır (taşma kabın yan boşluğu kadardır).
    Stil: `resources/css/ds/components/layout.css`.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props(['columns' => '2'])

@php
    $columns = DataVariants::option('cell-grid.columns', (string) $columns);
@endphp

<div {{ $attributes->merge(['class' => 'ui-cell-grid', 'data-columns' => $columns]) }}>{{ $slot }}</div>
