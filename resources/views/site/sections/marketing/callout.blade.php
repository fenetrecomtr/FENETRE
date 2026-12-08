{{--
    Çağrı kutusu: bilgi, uyarı ya da ipucu notu, okuma genişliğinde.
    Veri: $uid, $body, $title, $variant (DS türü), $icon
--}}
<div class="ui-container ui-section-flow" data-width="reading">
    <x-ui.callout :variant="$variant" :title="$title ?: null" :icon="$icon">{{ $body }}</x-ui.callout>
</div>
