{{-- Tablo başlık grubu (thead). Dar ekranda stack kipinde görsel olarak gizlenir, ekran okuyucuya açık kalır. --}}
@aware(['responsive' => 'scroll'])

<thead {{ $attributes->merge(['class' => 'ui-table-header', 'role' => $responsive === 'stack' ? 'rowgroup' : null]) }}>{{ $slot }}</thead>
