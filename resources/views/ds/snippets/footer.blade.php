<x-ui.footer label="Footer Links" copyright="Example Company" :columns="[['label' => 'Company', 'items' => [['label' => 'About', 'href' => '/about']]]]" :legal="[['label' => 'Privacy', 'href' => '/privacy']]">
    <x-slot:brand><x-ui.brand name="Example Company" /></x-slot:brand>
</x-ui.footer>
