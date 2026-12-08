{{--
    Yüklenen tablo: gövde yerine iskelet satırları. Ekran okuyucu tek bir "Yükleniyor" durumu duyar; iskelet çubukları gizlidir.
    `x-ui.table.body` içine konur; yerleşim zıplamasın diye gerçek `x-ui.table.header` aynen kalır ve tabloya `busy` verilir
    (meşgul durumu satırlarda değil tablo kabındadır). Props: columns (sütun sayısı, zorunlu), rows (iskelet satırı sayısı)
--}}
@aware(['responsive' => 'scroll'])

@props(['columns', 'rows' => 3])

@for ($row = 0; $row < max(1, (int) $rows); $row++)
    <tr class="ui-table-row ui-table-loading" @if ($responsive === 'stack') role="row" @endif>
        @for ($column = 0; $column < max(1, (int) $columns); $column++)
            <td class="ui-table-cell" @if ($responsive === 'stack') role="cell" @endif>
                @if ($row === 0 && $column === 0)
                    <span class="ui-sr-only" role="status">{{ __('ds_data.loading') }}</span>
                @endif
                <x-ui.skeleton shape="text" />
            </td>
        @endfor
    </tr>
@endfor
