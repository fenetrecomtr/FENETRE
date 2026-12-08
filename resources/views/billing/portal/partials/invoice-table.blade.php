{{--
    Fatura tablosu (genel bakış ve faturalar sekmesi). Dar ekranda satırlar kart olur (`stack`).
    Veri: $invoices (`PortalInvoiceRows::for()` çıktısı).
--}}
<x-ui.table responsive="stack" :label="__('site_customer_area.invoices.table')">
    <x-ui.table.header>
        <x-ui.table.row>
            <x-ui.table.head>{{ __('site_customer_area.invoices.number') }}</x-ui.table.head>
            <x-ui.table.head>{{ __('site_customer_area.invoices.date') }}</x-ui.table.head>
            <x-ui.table.head>{{ __('site_customer_area.invoices.status') }}</x-ui.table.head>
            <x-ui.table.head align="end">{{ __('site_customer_area.invoices.total') }}</x-ui.table.head>
            <x-ui.table.head align="end"><span class="ui-sr-only">{{ __('site_customer_area.invoices.actions') }}</span></x-ui.table.head>
        </x-ui.table.row>
    </x-ui.table.header>
    <x-ui.table.body>
        @foreach ($invoices as $invoice)
            <x-ui.table.row>
                <x-ui.table.cell header :label="__('site_customer_area.invoices.number')">
                    {{ $invoice['number'] }}
                    @if ($invoice['creditNote'])
                        <x-ui.badge size="sm" variant="outline">{{ __('site_customer_area.invoices.credit_note') }}</x-ui.badge>
                    @endif
                </x-ui.table.cell>
                <x-ui.table.cell :label="__('site_customer_area.invoices.date')">
                    @if ($invoice['issued'])
                        <time datetime="{{ $invoice['issuedIso'] }}">{{ $invoice['issued'] }}</time>
                    @else
                        -
                    @endif
                </x-ui.table.cell>
                <x-ui.table.cell :label="__('site_customer_area.invoices.status')">
                    <x-ui.badge size="sm" dot :variant="$invoice['status']['variant']">{{ $invoice['status']['label'] }}</x-ui.badge>
                </x-ui.table.cell>
                <x-ui.table.cell align="end" numeric :label="__('site_customer_area.invoices.total')">{{ $invoice['total'] }}</x-ui.table.cell>
                <x-ui.table.cell align="end">
                    <x-ui.button size="sm" variant="outline" icon="document-text" :href="$invoice['href']" :label="__('site_customer_area.invoices.download_for', ['number' => $invoice['number']])">{{ __('site_customer_area.invoices.download') }}</x-ui.button>
                </x-ui.table.cell>
            </x-ui.table.row>
        @endforeach
    </x-ui.table.body>
</x-ui.table>
