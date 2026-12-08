<x-ui.list variant="divided">
    <x-ui.list.item title="Invoices" description="Download past documents." href="/invoices" current />
    <x-ui.list.item title="Licences" description="Manage activations." />
</x-ui.list>
<x-ui.list.loading :rows="2" />
<x-ui.list.error href="/invoices" />
