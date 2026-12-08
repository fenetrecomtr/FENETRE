<x-ui.table label="Open Invoices" responsive="stack">
    <x-ui.table.caption sr-only>Open invoices</x-ui.table.caption>
    <x-ui.table.header>
        <x-ui.table.row>
            <x-ui.table.head>Number</x-ui.table.head>
            <x-ui.table.head numeric sort="none" href="/invoices?sort=amount">Amount</x-ui.table.head>
        </x-ui.table.row>
    </x-ui.table.header>
    <x-ui.table.body>
        <x-ui.table.row>
            <x-ui.table.cell header label="Number">INV-2026-000041</x-ui.table.cell>
            <x-ui.table.cell label="Amount" align="end" numeric>1,250.00</x-ui.table.cell>
        </x-ui.table.row>
    </x-ui.table.body>
    <x-ui.table.footer>
        <x-ui.table.row>
            <x-ui.table.cell header label="Number">Total</x-ui.table.cell>
            <x-ui.table.cell label="Amount" align="end" numeric>1,250.00</x-ui.table.cell>
        </x-ui.table.row>
    </x-ui.table.footer>
</x-ui.table>

<x-ui.table label="Archived Invoices">
    <x-ui.table.body>
        <x-ui.table.empty :colspan="2">No archived invoices.</x-ui.table.empty>
    </x-ui.table.body>
</x-ui.table>

<x-ui.table label="Loading Invoices" busy sticky-header>
    <x-ui.table.header>
        <x-ui.table.row>
            <x-ui.table.head>Number</x-ui.table.head>
            <x-ui.table.head numeric>Amount</x-ui.table.head>
        </x-ui.table.row>
    </x-ui.table.header>
    <x-ui.table.body>
        <x-ui.table.loading :columns="2" :rows="2" />
    </x-ui.table.body>
</x-ui.table>

<x-ui.table label="Unavailable Invoices">
    <x-ui.table.body>
        <x-ui.table.error :colspan="2" href="/invoices" />
    </x-ui.table.body>
</x-ui.table>
