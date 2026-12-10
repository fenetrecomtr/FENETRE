<nav aria-label="Section Menu" x-data="disclosure">
    <x-ui.nav-item :item="['label' => 'Products', 'href' => '/products', 'children' => [['label' => 'Catalogue', 'href' => '/products/catalogue']]]" />
</nav>

{{-- Wide menu: a heading per group plus described links; an item with an image becomes the featured card. --}}
<nav aria-label="Wide Menu" x-data="disclosure">
    <x-ui.nav-item :item="['label' => 'Solutions', 'href' => '/solutions', 'groups' => [
        ['label' => 'Websites', 'items' => [['label' => 'Design', 'href' => '/design', 'description' => 'Fast, modern sites']]],
        ['label' => 'Featured', 'items' => [['label' => 'Hosting', 'href' => '/hosting', 'description' => 'Domain and SSL in one place', 'image' => '/ds/example.svg']]],
    ]]" />
</nav>

<x-ui.nav.link href="/help" :current="true">
    <x-ui.nav.icon name="lifebuoy" />
    Help
</x-ui.nav.link>
