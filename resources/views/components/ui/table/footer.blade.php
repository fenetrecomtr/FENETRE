{{-- Tablo alt grubu (tfoot): toplam/özet satırları. --}}
@aware(['responsive' => 'scroll'])

<tfoot {{ $attributes->merge(['class' => 'ui-table-footer', 'role' => $responsive === 'stack' ? 'rowgroup' : null]) }}>{{ $slot }}</tfoot>
