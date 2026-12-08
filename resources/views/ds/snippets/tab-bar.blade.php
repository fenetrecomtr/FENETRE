<x-ui.tab-bar label="Account Tabs" :items="[
    ['label' => 'Home', 'href' => '/account', 'icon' => 'home', 'active' => true],
    ['label' => 'Invoices', 'href' => '/account/invoices', 'icon' => 'document-text'],
]" :more="[['label' => 'Profile', 'href' => '/account/profile', 'icon' => 'user']]" />
