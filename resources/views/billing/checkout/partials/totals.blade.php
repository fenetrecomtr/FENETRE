{{--
    Kalemler, ara toplam/indirim/vergi satırları ve toplam: ödeme formu özeti, ödeme bağlantısı ve sonuç sayfaları aynı bloğu basar.
    Veri: $summary (`CheckoutSummary`; tutarlar dile göre biçimlenmiştir).
--}}
<ul class="ui-stack" data-gap="sm">
    @foreach ($summary->lines as $line)
        <x-ui.summary-row as="li" :value="$line['amount']">
            <span class="checkout-line-label">
                {{ $line['label'] }}
                <x-ui.text as="span" variant="caption" class="checkout-line-period">{{ $line['period'] }}</x-ui.text>
            </span>
        </x-ui.summary-row>
    @endforeach
</ul>

<dl class="ui-stack" data-gap="xs" data-rule="top">
    @foreach ($summary->rows as $row)
        <x-ui.summary-row definition :label="$row['label']" :value="$row['value']" :tone="$row['kind'] === 'discount' ? 'success' : 'default'" />
    @endforeach
    <x-ui.summary-row definition emphasis :label="__('site_checkout.summary.total')" :value="$summary->total" />
</dl>

@if ($summary->taxNote)
    <x-ui.text variant="caption">{{ $summary->taxNote }}</x-ui.text>
@endif
