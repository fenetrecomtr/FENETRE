{{--
    Görsel bölümü (`image`): ölçülü <figure>. Alternatif metin zorunludur (bloğun doğrulaması); yazı <figcaption> olur.
    Değişkenler: $image (url, width, height), $alt, $caption, $link (ResolvedLink|null).
--}}
<div class="ui-container ui-section-image">
    <figure class="ui-section-image-figure">
        @if ($link)
            <x-ui.anchor :href="$link->href" :external="$link->newTab" :rel="$link->attributes()['rel'] ?? null" class="ui-section-image-link">
                <x-ui.image class="ui-section-image-media" :src="$image['url']" :alt="$alt" :width="$image['width'] ?: null" :height="$image['width'] ? $image['height'] : null" />
            </x-ui.anchor>
        @else
            <x-ui.image class="ui-section-image-media" :src="$image['url']" :alt="$alt" :width="$image['width'] ?: null" :height="$image['width'] ? $image['height'] : null" />
        @endif

        @if ($caption !== '')
            <figcaption class="ui-section-image-caption">{{ $caption }}</figcaption>
        @endif
    </figure>
</div>
