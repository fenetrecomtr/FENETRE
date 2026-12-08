{{-- PWA ayar sayfası: üretilen ikonların önizlemesi (JS'siz). --}}
<div class="pwa-preview">
    @foreach ($icons as $key => $icon)
        <figure class="pwa-preview__item">
            <img
                src="{{ $icon['url'] }}"
                width="{{ $icon['size'] }}"
                height="{{ $icon['size'] }}"
                alt="{{ __('pwa.preview.'.$key) }}"
                @class(['pwa-preview__icon', 'pwa-preview__icon--round' => $icon['masked']])
                loading="lazy"
            >
            <figcaption>{{ __('pwa.preview.'.$key) }}</figcaption>
        </figure>
    @endforeach
</div>
