{{--
    Hero (sistem): ortalanmış üst yazı, altında geniş sistem haritası. Merkezdeki ürünün çevresindeki kaynakları, alanları ve kanalları
    tek bakışta anlatan sayfa girişidir; metin ve harita aynı veriden gelir, harita süstür (anlam `x-ui.system-map` metin listesindedir).
    Açıklamada `**kalın**` işaretli kısım vurgulanır.
    Ölçek büyütülmez: başlık token'daki en büyük başlık basamağıdır (2xl); etki kompozisyondan gelir.

    Kullanım:  <x-ui.section.hero-system :title="__('...')" core="Core" :nodes="[['side' => 'top', 'label' => 'Sales', 'icon' => 'cart']]" :labels="['top' => 'Domains']" />
    Props:     title        Başlık (zorunlu)
               eyebrow      Başlık üstü kısa etiket
               description  Açıklama paragrafı
               actions      Eylem listesi (bkz. shared/b-actions)
               core         Haritanın merkez etiketi
               nodes        Harita düğümleri (bkz. `x-ui.system-map`): [side, label, caption, icon]
               labels       Kenar başlıkları: top, start, end, bottom
               mapLabel     Harita metin listesinin erişilebilir adı
               caption      Haritanın alt yazısı
               wordmark     Başlığın üstünde solarak biten büyük çizgi yazı (marka adı; süstür, boşsa basılmaz)
               headingTag   Başlık etiketi: h1 (varsayılan) | h2 | h3
               id           Başlık/aria kimliği için önek (verilmezse başlıktan türetilir)
--}}
@use('App\Support\DesignSystem\SectionVariants')
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')

@props([
    'title',
    'eyebrow' => null,
    'description' => null,
    'actions' => [],
    'core' => '',
    'nodes' => [],
    'labels' => [],
    'mapLabel' => null,
    'caption' => null,
    'wordmark' => null,
    'headingTag' => 'h1',
    'id' => null,
])

@php
    $tag = SectionVariants::option('hero-system.headingTag', $headingTag);
    $uid = SectionIds::make($title, $id);
    $mark = filled($wordmark) ? mb_strtoupper(trim((string) $wordmark)) : null;
    $lede = filled($description) ? preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e($description)) : null;
@endphp

<section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-hero-system']) }} data-section="hero-system" aria-labelledby="{{ $uid }}-title">
    <div class="ui-container ui-hero-system-inner">
        @if ($mark)
            <svg class="ui-hero-system-wordmark" viewBox="0 0 1000 200" focusable="false" aria-hidden="true">
                <defs>
                    {{-- Dolu yazıdan iç aşındırmayı çıkarır: yalnız dış çizgi kalır, değişken yazı tipinin üst üste binen konturları görünmez --}}
                    <filter id="{{ $uid }}-outline" x="-2%" y="-2%" width="104%" height="104%">
                        <feMorphology in="SourceAlpha" operator="erode" radius="1.6" result="inner" />
                        <feComposite in="SourceGraphic" in2="inner" operator="out" />
                    </filter>
                </defs>
                <text filter="url(#{{ $uid }}-outline)" x="500" y="188" font-size="250" text-anchor="middle" textLength="960" lengthAdjust="spacingAndGlyphs">{{ $mark }}</text>
            </svg>
        @endif

        <div class="ui-hero-system-copy">
            @if ($eyebrow)
                <p class="ui-sb-eyebrow">{{ $eyebrow }}</p>
            @endif

            <x-ui.heading :level="SectionHeading::level($tag)" size="2xl" id="{{ $uid }}-title" class="ui-hero-system-title">{{ $title }}</x-ui.heading>

            @if ($lede)
                <p class="ui-sb-lede">{!! $lede !!}</p>
            @endif

            <x-ui.section.shared.b-actions :actions="$actions" />
        </div>

        {{-- Sahne: çerçevede harita + alt yazı --}}
        <figure class="ui-hero-system-stage">
            <div class="ui-hero-system-frame">
                <x-ui.system-map :core="$core" :nodes="$nodes" :labels="$labels" :label="$mapLabel" />
            </div>
            @if ($caption)
                <figcaption class="ui-hero-system-caption">{{ $caption }}</figcaption>
            @endif
        </figure>
    </div>
</section>
