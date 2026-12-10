{{--
    Etiket listesi: etiketleri/konuları satır satır dizer. Alt bileşen: tag-list.item. İki kullanım:
        <x-ui.tag-list :items="['Laravel', ['label' => 'Blog', 'href' => '/blog', 'count' => 12]]" />
        <x-ui.tag-list><x-ui.tag-list.item href="/blog">Blog</x-ui.tag-list.item></x-ui.tag-list>
    Props:  items    metin ya da ['label', 'href', 'count'] dizileri
            variant  soft (dolgulu) | outline (çizgili) | plain (çıplak metin)
            size     sm | md
            label    liste adı (ekran okuyucu); verilmezse "Etiketler"
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'items' => [],
    'variant' => 'soft',
    'size' => 'md',
    'label' => null,
])

@php
    $variant = DataVariants::for('tag-list')->variant($variant);
    $size = DataVariants::for('tag-list')->size($size);
@endphp

<ul {{ $attributes->merge(['class' => 'ui-tag-list', 'data-variant' => $variant, 'data-size' => $size, 'aria-label' => $label ?? __('ds_data.tag_list_label')]) }}>
    @foreach ($items as $item)
        @php($tag = is_array($item) ? $item : ['label' => $item])
        <x-ui.tag-list.item :variant="$variant" :size="$size" :href="$tag['href'] ?? null" :count="$tag['count'] ?? null">{{ $tag['label'] }}</x-ui.tag-list.item>
    @endforeach
    {{ $slot }}
</ul>
