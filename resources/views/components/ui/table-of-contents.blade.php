{{--
    İçindekiler: sayfa içi bağlantı listesi. Props:
        items        [['id' => 'bolum', 'label' => 'Bölüm', 'level' => 2|3], …] — level 3 girintili alt madde olur
        title        başlık (verilmezse genel "İçindekiler"); false ise görünür başlık yok (açılır kipte özet yine genel adı taşır)
        collapsible  true ise <details> içinde açılır/kapanır: SSR'de kapalıdır, geniş görünümde ilk boyamadan itibaren açık çizilir
        sticky       true ise geniş yerleşimde kaydırırken üstte sabit kalır
        variant      default (çıplak) | rail (sol çizgili, bağlantılar sade)
    JS iyileştirmesi (uiToc): görünür bölümün bağlantısı aria-current="location" olur. JS'siz tüm bağlantılar yine çalışır.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'items' => [],
    'title' => null,
    'collapsible' => false,
    'sticky' => false,
    'variant' => 'default',
])

@php
    $variant = DataVariants::for('table-of-contents')->variant($variant);
    $heading = $title === false ? null : ($title ?? __('ds_data.toc_title'));
@endphp

@if (count($items) > 0)
    <nav {{ $attributes->merge(['class' => 'ui-toc', 'data-variant' => $variant, 'data-sticky' => $sticky ? 'true' : null, 'aria-label' => $heading ?? __('ds_data.toc_title'), 'x-data' => 'uiToc']) }}>
        <{{ $collapsible ? 'details' : 'div' }} class="ui-toc-inner">
            @if ($collapsible)
                <summary class="ui-toc-title ui-toc-summary chrome hit-area">
                    <span>{{ $heading ?? __('ds_data.toc_title') }}</span>
                    <x-ui.icon name="chevron-down" size="sm" class="ui-toc-chevron" />
                </summary>
            @elseif ($heading)
                <p class="ui-toc-title">{{ $heading }}</p>
            @endif
            <ol class="ui-toc-list">
                @foreach ($items as $item)
                    <li class="ui-toc-item" data-level="{{ ($item['level'] ?? 2) >= 3 ? 3 : 2 }}">
                        <a class="ui-toc-link" href="#{{ $item['id'] }}">{{ $item['label'] }}</a>
                    </li>
                @endforeach
            </ol>
        </{{ $collapsible ? 'details' : 'div' }}>
    </nav>
@endif
