{{--
    Telefon ve tablet alt sekme çubuğu (lg altı). Sekmeler panel menülerinden türetilir (`TabBarBuilder`): ana sayfa, üst bar
    menüsünün kök ögeleri; sığmayanlar ve `mobile_extra` menüsü "Daha Fazla" sayfasındadır.
--}}
@php($tabs = $chrome['tabs'])

@if ($tabs['items'] !== [])
    <x-ui.tab-bar :items="$tabs['items']" :more="$tabs['more']" :max-visible="$tabs['cells']" :more-label="__('site_chrome.tab_more')" />
@endif
