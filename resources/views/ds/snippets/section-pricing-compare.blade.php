<x-ui.section.pricing-compare title="Compare Plans" :plans="[
    ['name' => 'Start', 'price' => '€ 19', 'period' => '/ month', 'cta' => ['label' => 'Choose', 'href' => '/contact']],
    ['name' => 'Team', 'price' => '€ 49', 'period' => '/ month', 'featured' => true, 'cta' => ['label' => 'Choose', 'href' => '/contact']],
]" :groups="[['title' => 'Included', 'rows' => [
    ['label' => 'Invoicing', 'values' => [true, true]],
    ['label' => 'Users', 'values' => ['3', '15']],
]]]" />
