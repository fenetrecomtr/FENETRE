{{--
    Hover card: bağlantı/ad üzerine gelince ya da odaklanınca açılan zengin önizleme kartı (profil, kısa özet).
    İçerik yalnız tamamlayıcıdır; asıl bilgi bağlantının hedef sayfasında bulunmalıdır. CSS ile çalışır (JS'siz);
    JS yalnız Esc ile kapatmayı ekler. Dokunmatik cihazlarda bağlantı doğrudan hedef sayfaya gider.
    Kök ve kart satır içi (<span>) olduğundan paragraf içinde de geçerlidir; bu yüzden kart içeriği YALNIZ satır içi
    (phrasing) öğelerden oluşur (<span>, <strong>, <x-ui.avatar> ...); <p>/<div>/<ul> gibi blok öğe konmaz — blok yerleşim
    için içerikte `display` CSS'iyle biçimlenen <span> kullanılır.
    Kullanım:  <x-ui.hover-card align="start" placement="bottom">
                   <x-slot:trigger><a href="/ekip/ayse">Ayşe</a></x-slot:trigger>
                   Kart içeriği
               </x-ui.hover-card>
    Props:     placement  bottom (varsayılan) | top
               align      start (varsayılan) | center | end
    Slotlar:   trigger (odaklanabilir öğe: bağlantı/düğme), varsayılan = kart içeriği
--}}
@props([
    'placement' => 'bottom',
    'align' => 'start',
])

@php
    $placement = \App\Support\DesignSystem\OverlayStyle::hoverCardPlacement($placement);
    $align = \App\Support\DesignSystem\OverlayStyle::hoverCardAlign($align);
@endphp

<span {{ $attributes->class(['ui-hover-card']) }} data-placement="{{ $placement }}" data-align="{{ $align }}" x-data="uiHint">
    {{ $trigger }}
    <span class="ui-hover-card-content" data-ui-hint-content>{{ $slot }}</span>
</span>
