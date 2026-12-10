<x-ui.page-header title="Invoices" description="All documents of your account." eyebrow="Account" :breadcrumbs="[['label' => 'Home', 'href' => '/'], ['label' => 'Invoices']]">
    <x-slot:actions><x-ui.button size="sm">New Invoice</x-ui.button></x-slot:actions>
</x-ui.page-header>

{{-- With a visual: text on the left, the media slot on the right --}}
<x-ui.page-header as="h2" title="About Us" description="Who we are and how we work.">
    <x-slot:actions><x-ui.button>Contact Us</x-ui.button></x-slot:actions>
    <x-slot:media>
        <x-ui.iso-scene core="Core" :nodes="[['label' => 'License', 'caption' => 'License key verified']]" />
    </x-slot:media>
</x-ui.page-header>
