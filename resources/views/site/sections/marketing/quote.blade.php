{{--
    Alıntı: tasarım sistemi alıntı bileşeni; düzyazı gibi kabın tamamını kullanır.
    Veri: $uid, $text, $source, $variant default|card
--}}
<div class="ui-container ui-section-flow">
    <x-ui.quote :author="$source ?: null" :variant="$variant">{{ $text }}</x-ui.quote>
</div>
