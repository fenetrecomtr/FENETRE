{{--
    Görsel: boyutu bilinen, gecikmeli yüklenen, erişilebilir adı zorunlu <img>. Ham <img> görünümlerde yazılmaz; bu bileşen kullanılır.
    Kullanım: <x-ui.image src="/yol/urun.webp" alt="Ürün ekranı" :width="960" :height="640" />
              <x-ui.image src="/yol/desen.webp" alt="" />   (süs görseli: boş alt, ekran okuyucu atlar)
    Props: src  görsel adresi; alt  alternatif metin (zorunlu; süs görselinde bilinçli olarak "");
           width / height  içsel boyut (verilirse düzen kayması olmaz); eager  ekran üstü (LCP) görselinde true: hemen yüklenir ve öncelik alır
    Varsayılan: loading="lazy" decoding="async". En fazla kapsayıcı genişliği; yükseklik oranı korur.
    Stil: `resources/css/ds/components/primitives.css`.
--}}
@props([
    'src',
    'alt',
    'width' => null,
    'height' => null,
    'eager' => false,
])

<img {{ $attributes->merge([
    'class' => 'ui-image',
    'src' => $src,
    'alt' => $alt,
    'width' => $width,
    'height' => $height,
    'loading' => $eager ? 'eager' : 'lazy',
    'decoding' => 'async',
    'fetchpriority' => $eager ? 'high' : null,
]) }}>
