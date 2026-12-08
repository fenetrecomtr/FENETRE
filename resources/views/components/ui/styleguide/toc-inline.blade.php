{{-- Dar ekranda sayfa başında açılır içindekiler (geniş ekranda yan raydaki içindekiler görünür, bu gizlenir). Props: items. --}}
@props(['items' => []])

@if (count($items) > 0)
    <div class="sg-toc-inline">
        <x-ui.table-of-contents :items="$items" :title="__('ds_styleguide.on_this_page')" collapsible />
    </div>
@endif
