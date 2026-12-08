{{--
    Uygulama kabuğu (müşteri alanı): lg ve üstünde sol kenar çubuğu + içerik; altında yalnız içerik (menü alt sekme çubuğundadır).
    Kenar çubuğu üst çubuğun altına yapışır ve kendi içinde kaydırılır. Alt sekme çubuğu varsa içeriğe alt boşluk bırakılır.

    Slotlar: sidebar  <x-ui.sidebar> · (varsayılan)  sayfa içeriği
--}}
<div {{ $attributes->merge(['class' => 'ui-app-shell']) }}>
    <div class="ui-app-shell-side">{{ $sidebar ?? '' }}</div>
    <div class="ui-app-shell-main">{{ $slot }}</div>
</div>
