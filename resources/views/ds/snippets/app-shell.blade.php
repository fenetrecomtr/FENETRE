<x-ui.app-shell>
    <x-slot:sidebar>
        <x-ui.sidebar label="Account Menu" :sections="[['label' => 'Account', 'items' => [
            ['label' => 'Overview', 'href' => '/account', 'icon' => 'home', 'active' => true],
            ['label' => 'Invoices', 'href' => '/account/invoices', 'icon' => 'document-text'],
        ]]]" />
    </x-slot:sidebar>

    <div class="ui-page-body">
        <x-ui.text>Page content sits beside the sidebar.</x-ui.text>
    </div>
</x-ui.app-shell>
