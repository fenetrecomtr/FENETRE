<x-ui.plan.group>
    <x-ui.plan heading-tag="h2" name="Team" description="For growing teams." :featured="true">
        <x-slot:price><x-ui.price amount="€ 49" period="/ month" /></x-slot:price>
        <x-ui.plan.features label="Included" :items="[['name' => 'Accounting', 'href' => '/modules/accounting'], ['name' => 'Support']]" />
        <x-slot:actions><x-ui.button full href="/contact">Get Started</x-ui.button></x-slot:actions>
    </x-ui.plan>
</x-ui.plan.group>
