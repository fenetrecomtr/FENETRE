{{--
    Alıntı: tasarım sistemi alıntı bileşeni, okuma genişliğinde.
    Veri: $uid, $text, $source, $variant default|card
--}}
<div class="ui-container ui-section-flow" data-width="reading">
    <x-ui.quote :author="$source ?: null" :variant="$variant">{{ $text }}</x-ui.quote>
</div>
