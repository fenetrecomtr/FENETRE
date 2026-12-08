{{--
    Sistem yüzeyi düğmesi: tasarım sisteminin düğmesinin (`x-ui.button`) bağımsız karşılığı. Hata, çevrimdışı, e-posta tercihi ve hesap kilidi
    sayfaları uygulama CSS'ini (Vite) yükleyemediğinden `public/errors/errors.css` ile çizilir; ham etiket yalnız burada (ve kardeş `x-sys.*`
    bileşenlerinde) yazılır, görünümler bunları çağırır.
    Kullanım: <x-sys.button href="/">Ana Sayfa</x-sys.button>
              <x-sys.button type="submit" variant="outline">Kaydet</x-sys.button>
    Props: href  verilirse bağlantı olur; type  düğme türü (varsayılan submit); variant  default | outline
--}}
@props([
    'href' => null,
    'type' => 'submit',
    'variant' => 'default',
])

@php
    $variant = $variant === 'outline' ? 'outline' : 'default';
@endphp

@if ($href !== null)
    <a {{ $attributes->merge(['class' => 'sys-button', 'data-variant' => $variant, 'href' => $href]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => 'sys-button', 'data-variant' => $variant, 'type' => $type]) }}>{{ $slot }}</button>
@endif
