{{--
    Çağrı kutusu: bilgi, uyarı ya da ipucu notu; düzyazı gibi kabın tamamını kullanır.
    Veri: $uid, $body, $title, $variant (DS türü), $icon
--}}
<div class="ui-container ui-section-flow">
    <x-ui.callout :variant="$variant" :title="$title ?: null" :icon="$icon">{{ $body }}</x-ui.callout>
</div>
