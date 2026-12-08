<x-ui.error-summary title="Check the Form" :entries="[['id' => 'demo-email', 'message' => 'Enter a valid email address.']]" />
<x-ui.field for="demo-email" label="Email" error="Enter a valid email address.">
    <x-ui.input id="demo-email" name="email" type="email" />
</x-ui.field>
