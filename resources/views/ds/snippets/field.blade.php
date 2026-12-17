<x-ui.field for="demo-company" label="Company" help="As it appears on invoices." required>
    <x-ui.input id="demo-company" name="company" autocomplete="organization" />
</x-ui.field>
<x-ui.field for="demo-name" label="Full name" label-hidden>
    <x-ui.input id="demo-name" name="name" autocomplete="name" placeholder="Full name" />
</x-ui.field>
<x-ui.field for="demo-phone" label="Phone" help="Include the country code." help-placement="before">
    <x-ui.input id="demo-phone" name="phone" type="tel" autocomplete="tel" />
</x-ui.field>
