{{--
    Hero (ürün): asimetrik üç kolon. Solda metin, ortada çerçeveli ürün görseli, sağda kenar notları.
    Ölçek büyütülmez: başlık token'daki en büyük başlık basamağıdır (2xl); etki kompozisyondan gelir.

    Kullanım:  <x-ui.section.hero-product :title="__('...')" :notes="[['title' => '...', 'text' => '...']]" :image="['src' => '...', 'alt' => '...']" />
    Props:     title        Başlık (zorunlu)
               eyebrow      Başlık üstü kısa etiket
               description  Açıklama paragrafı
               actions      Eylem listesi (bkz. shared/b-actions)
               notes        Kenar notları: [title (zorunlu), text, icon (isteğe bağlı Heroicons adı)]; başlığı boş not atılır
               image        Ürün görseli: [src, alt, width, height, srcset, sizes]; ilk ekran görseli olduğundan hemen yüklenir (fetchpriority=high); verilmezse `media` slotu, o da yoksa yer tutucu çizilir
               caption      Görsel alt yazısı
               headingTag   Başlık etiketi: h1 (varsayılan) | h2 | h3
               id           Başlık/aria kimliği için önek (verilmezse başlıktan türetilir)
    Slotlar:   media        Görsel yerine özel içerik (ör. çizim, gömülü ekran)
--}}
@use('App\Support\DesignSystem\SectionVariants')
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'title',
    'eyebrow' => null,
    'description' => null,
    'actions' => [],
    'notes' => [],
    'image' => null,
    'caption' => null,
    'headingTag' => 'h1',
    'id' => null,
])

@php
    $tag = SectionVariants::option('hero-product.headingTag', $headingTag);
    $uid = SectionIds::make($title, $id);
    // Başlığı boş not atılır.
    $notes = SectionItems::keep($notes, ['title']);
    $hasMedia = isset($media) && $media->isNotEmpty();
@endphp

<section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-hero-product']) }} data-section="hero-product" aria-labelledby="{{ $uid }}-title">
    <div class="ui-container ui-hero-product-grid" data-notes="{{ count($notes) > 0 ? 'true' : 'false' }}">
        {{-- Metin kolonu --}}
        <div>
            @if ($eyebrow)
                <p class="ui-sb-eyebrow">{{ $eyebrow }}</p>
            @endif

            <x-ui.heading :level="SectionHeading::level($tag)" size="2xl" id="{{ $uid }}-title" class="ui-hero-product-title">{{ $title }}</x-ui.heading>

            @if ($description)
                <p class="ui-sb-lede">{{ $description }}</p>
            @endif

            <x-ui.section.shared.b-actions :actions="$actions" />
        </div>

        {{-- Ürün sahnesi: köşe kırpma işaretli çerçeve + alt yazı --}}
        <figure class="ui-hero-product-stage">
            <div class="ui-hero-product-frame">
                @if ($hasMedia)
                    {{ $media }}
                @elseif ($image)
                    <img
                        src="{{ $image['src'] }}"
                        alt="{{ $image['alt'] ?? '' }}"
                        @isset($image['width']) width="{{ $image['width'] }}" @endisset
                        @isset($image['height']) height="{{ $image['height'] }}" @endisset
                        @isset($image['srcset']) srcset="{{ $image['srcset'] }}" sizes="{{ $image['sizes'] ?? '100vw' }}" @endisset
                        decoding="async"
                        fetchpriority="high"
                    >
                @else
                    <span class="ui-hero-product-placeholder" aria-hidden="true"><x-ui.icon name="photo" size="lg" /></span>
                @endif
            </div>
            @if ($caption)
                <figcaption class="ui-hero-product-caption">{{ $caption }}</figcaption>
            @endif
        </figure>

        {{-- Kenar notları --}}
        @if (count($notes) > 0)
            <ul class="ui-hero-product-notes" aria-label="{{ __('ds_sections_b.hero_notes') }}">
                @foreach ($notes as $note)
                    <li class="ui-hero-product-note">
                        @if (filled($note['icon'] ?? null))
                            <x-ui.icon :name="$note['icon']" size="sm" class="ui-hero-product-note-icon" />
                        @endif
                        <p class="ui-hero-product-note-title">{{ $note['title'] }}</p>
                        @isset($note['text'])
                            <p class="ui-hero-product-note-text">{{ $note['text'] }}</p>
                        @endisset
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
