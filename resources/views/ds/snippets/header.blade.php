<x-ui.header brand-label="Example Company" label="Primary Menu" :items="[
    ['label' => 'Products', 'href' => '/products'],
    ['label' => 'Company', 'children' => [['label' => 'About', 'href' => '/about']]],
]">
    <x-slot:brand><x-ui.brand name="Example Company" /></x-slot:brand>
    <x-slot:actions><x-ui.button size="sm" href="/contact">Contact</x-ui.button></x-slot:actions>
</x-ui.header>
