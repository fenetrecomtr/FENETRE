<x-ui.section.faq-split title="Questions" description="Short answers about hosting, updates and support." :actions="[
    ['label' => 'Open a support request', 'href' => '/contact/', 'variant' => 'outline'],
]" :items="[
    ['question' => 'Where is the data stored?', 'answer' => 'On your own server.', 'open' => true],
    ['question' => 'How are updates delivered?', 'answer' => 'From inside the application.'],
]" />
