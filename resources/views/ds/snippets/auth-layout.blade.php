<x-ui.auth-layout :brand="['name' => 'Company Name', 'logo' => null, 'home' => '/']">
    <x-ui.heading level="1" size="xl">Sign In</x-ui.heading>
    <x-ui.button full>Continue</x-ui.button>

    <x-slot:visual>
        <x-ui.auth-visual name="Company Name" title="One Account" text="Licenses and invoices in one place." />
    </x-slot:visual>
</x-ui.auth-layout>
