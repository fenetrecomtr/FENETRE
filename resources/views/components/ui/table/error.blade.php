{{--
    Yüklenemeyen tablo: hata iletisi ve yeniden dene eylemi. `x-ui.table.body` içine konur.
    Props: colspan (zorunlu), message (varsayılan genel ileti), href (yeniden dene bağlantısı; verilmezse `actions` slotu kullanılır)
--}}
@aware(['responsive' => 'scroll'])

@props(['colspan', 'message' => null, 'href' => null])

<tr class="ui-table-row" @if ($responsive === 'stack') role="row" @endif>
    <td colspan="{{ $colspan }}" @if ($responsive === 'stack') role="cell" @endif {{ $attributes->merge(['class' => 'ui-table-cell ui-table-empty']) }}>
        <div class="ui-load-error" role="alert">
            <x-ui.icon name="exclamation-triangle" />
            <p>{{ $message ?? __('ds_data.load_error') }}</p>
            @if (filled($href))
                <x-ui.button :href="$href" variant="outline" size="sm" icon="arrow-path">{{ __('ds_data.retry') }}</x-ui.button>
            @elseif (isset($actions))
                {{ $actions }}
            @endif
        </div>
    </td>
</tr>
