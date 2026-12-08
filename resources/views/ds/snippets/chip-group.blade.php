<x-ui.chip-group label="Filter by Topic">
    <x-ui.chip href="/posts" :current="true" variant="soft">All</x-ui.chip>
    <x-ui.chip href="/posts?topic=finance">Finance</x-ui.chip>
</x-ui.chip-group>
