<nav aria-label="Section Menu" x-data="disclosure">
    <x-ui.nav-item :item="['label' => 'Products', 'href' => '/products', 'children' => [['label' => 'Catalogue', 'href' => '/products/catalogue']]]" />
</nav>

<x-ui.nav.link href="/help" :current="true">
    <x-ui.nav.icon name="lifebuoy" />
    Help
</x-ui.nav.link>
