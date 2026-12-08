{{-- Tablo gövde grubu (tbody). --}}
@aware(['responsive' => 'scroll'])

<tbody {{ $attributes->merge(['class' => 'ui-table-body', 'role' => $responsive === 'stack' ? 'rowgroup' : null]) }}>{{ $slot }}</tbody>
