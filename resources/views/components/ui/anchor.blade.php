{{--
    Bağlantı çekirdeği: metin bağlantısı (link) ve gezinti bağlantısı (nav.link) bu dosyadan geçer. Düğme (button) ve diğer bileşenler
    ham <a> basar ama adresi ve dış bağlantı niteliklerini AYNI kaynaktan alır: `App\Support\DesignSystem\SafeHref` + `x-ui.external-hint`.
    Adres panelden düzenlenebilir veri olabildiği için tehlikeli şemalar (javascript:, data:, vbscript:) engellenir ve "#" olur.

    Props: href  adres · current  geçerli sayfa (aria-current="page") · external  yeni sekmede açar + güvenli rel + ekran okuyucu notu
           icon  dış bağlantıda görünür ikon da ekler (yalnız metin bağlantılarında)
    Sınıf ve diğer nitelikler çağıran bileşenden gelir.
--}}
@props([
    'href' => null,
    'current' => false,
    'external' => false,
    'icon' => false,
])

{{-- İçerik boşluksuz basılır: bağlantının başındaki/sonundaki satır sonları alt çizgiyi metnin ötesine taşırdı. $slot zaten kaçışlanmış HTML'dir. --}}
<a {{ $attributes->merge(\App\Support\DesignSystem\SafeHref::attributes($href, $external, $current)) }}>{!! trim((string) $slot) !!}@if ($external)<x-ui.external-hint :icon="$icon" />@endif</a>
