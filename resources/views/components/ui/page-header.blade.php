{{--
    Sayfa başlığı bloğu: sitedeki TEK sayfa başlığı. (Üst etiket şeridi) + başlık + açıklama + yol + meta + eylemler; eylemler
    açıklamanın altındadır. Kapın iki yanında taramalı kenar sütunları ve ray çizgileri (lg ve üstü), arkada altta yoğun, yukarı
    doğru solan nokta deseni ve yatay kayan çapraz ışık şeritleri vardır (hareket azaltmada şeritler durur). Kompakt ölçektir;
    başlık en büyük basamağı (2xl) aşmaz. Alt kenarında 1px çizgi vardır; "muted" varyantı sakin zemin bandıdır.

    `media` slotu doluysa başlık iki kolon olur: solda metin, sağda görsel (örn. <x-ui.iso-scene>); iki kolonun arasında da bir
    ray çizgisi çizilir, dar ekranda görsel metnin altına iner. Görsel süstür: anlam başlıkta ve açıklamadadır.
    Şerit, kenar sütunları ve ray çizgileri HER sayfa başlığında vardır (yeni sayfa bileşeni kullandığı anda aynı kalıbı alır); sayfaya
    özgü olan yalnız etiket, not ve (isteğe bağlı) görseldir.
    Görselli ve görselsiz sayfalar aynı bileşendir; hangisinin kullanılacağı sayfanın kararıdır.

    Props: title        başlık metni (zorunlu)
           description  açıklama (isteğe bağlı)
           eyebrow      başlığın üstündeki şerit etiketi (büyük harfle yazılır); verilmezse yolun üst basamağının adı (yol da yoksa şerit boş kalır)
           eyebrowNote  şeritte etiketin sağındaki 3-4 sözcüklük sayfaya özgü kısa not (etiket yoksa basılmaz)
           breadcrumbs  <x-ui.breadcrumb> öğeleri; verilirse başlık ve açıklamanın altında basılır
           breadcrumbLabel  Konum yolunun erişilebilir adı (varsayılan: genel ad; aynı sayfada birden çok başlık örneği varsa ayırt etmek için)
           variant      default | muted
           align        start (varsayılan) | center (görselli başlıkta yok sayılır)
           as           başlık etiketi: h1 (varsayılan) ya da h2
    Slotlar: meta     başlık altı küçük bilgiler (tarih, yazar, durum) · actions  açıklamanın altındaki düğmeler
             media    sağ kolondaki görsel
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'eyebrowNote' => null,
    'breadcrumbs' => [],
    'breadcrumbLabel' => null,
    'variant' => 'default',
    'align' => 'start',
    'as' => 'h1',
])

@php
    $variant = DataVariants::for('page-header')->variant($variant);
    $tag = DataVariants::option('page-header.as', $as);
    $hasMedia = isset($media) && trim((string) $media) !== '';
    // Görselli başlık her zaman başa hizalıdır.
    $align = $hasMedia ? 'start' : DataVariants::option('page-header.align', $align);
    // Şerit etiketi: açıkça verilmediyse yolun üst basamağı (son basamak sayfanın kendisidir).
    $crumbs = collect($breadcrumbs)->values();
    $eyebrow = filled($eyebrow) ? $eyebrow : ($crumbs->count() >= 2 ? $crumbs[$crumbs->count() - 2]['label'] ?? null : null);
@endphp

<div {{ $attributes->merge(['class' => 'ui-page-header', 'data-variant' => $variant, 'data-align' => $align]) }}>
    {{-- Arka plan (süs): kayan çapraz ışık şeritleri + nokta deseni; alttan yukarı solar --}}
    <div class="ui-page-header-backdrop" aria-hidden="true">
        <div class="ui-page-header-beams">
            @foreach (['color', 'wipe'] as $layer)
                <div class="ui-page-header-beams-layer" data-layer="{{ $layer }}">
                    @foreach (range(1, 3) as $tile)
                        <div class="ui-page-header-beams-tile"></div>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="ui-page-header-dots"></div>
    </div>

    {{-- Etiket şeridi: kendi tam genişlik satırı; alt çizgisi kenar sütunlarının içinden de geçer --}}
    <div class="ui-page-header-strip">
        <div class="ui-page-header-edge" aria-hidden="true"></div>
        <div class="ui-page-header-bar">
            @if (filled($eyebrow))
                <p class="ui-page-header-eyebrow">{{ $eyebrow }}</p>
            @endif
            @if (filled($eyebrow) && filled($eyebrowNote))
                <p class="ui-page-header-note">{{ $eyebrowNote }}</p>
            @endif
        </div>
        <div class="ui-page-header-edge" aria-hidden="true"></div>
    </div>

    {{-- Çerçeve: iki yanda taramalı kenar sütunu (lg+) + ortada içerik --}}
    <div class="ui-page-header-frame">
        <div class="ui-page-header-edge" aria-hidden="true"></div>

        <div class="ui-page-header-center">
            <div class="ui-page-header-inner" data-media="{{ $hasMedia ? 'true' : 'false' }}">
                <div class="ui-page-header-main">
                    <{{ $tag }} class="ui-page-header-title">{{ $title }}</{{ $tag }}>

                    @if (filled($description))
                        <p class="ui-page-header-description">{{ $description }}</p>
                    @endif

                    @if (collect($breadcrumbs)->isNotEmpty())
                        <x-ui.breadcrumb :items="$breadcrumbs" :label="$breadcrumbLabel" />
                    @endif

                    @if (isset($meta) && trim((string) $meta) !== '')
                        <div class="ui-page-header-meta">{{ $meta }}</div>
                    @endif

                    @if (isset($actions) && trim((string) $actions) !== '')
                        <div class="ui-page-header-actions">{{ $actions }}</div>
                    @endif
                </div>

                @if ($hasMedia)
                    <div class="ui-page-header-media">{{ $media }}</div>
                @endif
            </div>
        </div>

        <div class="ui-page-header-edge" aria-hidden="true"></div>
    </div>
</div>
