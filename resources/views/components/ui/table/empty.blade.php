{{-- Boş tablo satırı. Props: colspan (sütun sayısı, zorunlu). Slot verilmezse genel "kayıt yok" metni. --}}
@aware(['responsive' => 'scroll'])

@props(['colspan' => 1])

<tr class="ui-table-row" @if ($responsive === 'stack') role="row" @endif>
    <td colspan="{{ $colspan }}" @if ($responsive === 'stack') role="cell" @endif {{ $attributes->merge(['class' => 'ui-table-cell ui-table-empty']) }}><span class="ui-table-value" role="status">{{ $slot->isEmpty() ? __('ds_data.table_empty') : $slot }}</span></td>
</tr>
