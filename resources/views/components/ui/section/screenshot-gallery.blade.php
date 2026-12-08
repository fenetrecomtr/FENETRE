{{--
    Ekran görüntüsü galerisi: pencere çubuklu çerçeveli ekranlar, JS'siz yatay kaydırma (scroll-snap). Kaydırma alanı klavyeyle odaklanır
    ve ok tuşlarıyla kayar. Görsellerde boyut verildiğinde yer ayrılır; çerçeve her durumda sabit en/boy oranındadır.

    Kullanım:  <x-ui.section.screenshot-gallery :title="..." :items="[['src' => ..., 'alt' => ..., 'caption' => ...]]" />
    Props:     eyebrow      Başlığın üstündeki kısa etiket
               title        Bölüm başlığı (zorunlu)
               items        Ekranlar (zorunlu): src (yoksa yer tutucu çizilir), alt, caption, width, height
                            Çerçeve her ekranda 16/10 sabit orandadır (satır eşit yükseklikte kalır; fazlası üst-soldan hizalı kırpılır): ekran görüntülerini 16/10 hazırlayın.
                            `alt` görselin ne gösterdiğini söyler; altyazı (caption) ile aynı metin olmamalıdır (altyazı varken aynıysa alt boş yazılır)
                            Kaydırılabilir olduğunda önceki/sonraki düğmeleri belirir (JS varsa)
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'items' => [],
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Dizi olmayan öğe atılır; hiç öğe kalmazsa bölüm basılmaz.
    $items = SectionItems::keep($items);
@endphp

@if ($items !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-screenshot-gallery']) }} data-section="screenshot-gallery" aria-labelledby="{{ $uid }}-title" x-data="scrollStrip" x-on:resize.window="update">
        <div class="ui-container ui-section-screenshot-gallery-inner">
            <div class="ui-section-screenshot-gallery-head">
                <div>
                    @if (filled($eyebrow))
                        <p class="ui-sb-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>
                </div>

                {{-- Yalnız JS çalışıp kaydırılacak bir şey varken görünür (data-visible); JS yokken kaydırma çubuğu, dokunma ve ok tuşları yeter. --}}
                <div class="ui-sb-strip-nav" data-visible="false" x-ref="nav">
                    <x-ui.button variant="outline" size="icon" icon="chevron-left" :label="__('ds_sections_a.gallery_previous')" x-ref="previousButton" x-on:click="previous" />
                    <x-ui.button variant="outline" size="icon" icon="chevron-right" :label="__('ds_sections_a.gallery_next')" x-ref="nextButton" x-on:click="next" />
                </div>
            </div>

            {{-- Kaydırma alanı ayrı bir adla etiketlenir: bölümle aynı adı taşıyan ikinci bir bölge işareti oluşturmaz. --}}
            <div class="ui-section-screenshot-gallery-viewport" role="region" aria-label="{{ __('ds_sections_a.gallery_scroll') }}" tabindex="0" x-ref="viewport" x-on:scroll.passive="update">
                <ul class="ui-section-screenshot-gallery-track">
                    @foreach ($items as $item)
                        <li class="ui-section-screenshot-gallery-item">
                            <figure class="ui-section-screenshot-gallery-screen">
                                {{-- Pencere çubuğu: yalnız süs; erişilebilirlik ağacından gizli. --}}
                                <div class="ui-section-screenshot-gallery-bar" aria-hidden="true">
                                    <span class="ui-section-screenshot-gallery-dot"></span>
                                    <span class="ui-section-screenshot-gallery-dot"></span>
                                    <span class="ui-section-screenshot-gallery-dot"></span>
                                </div>
                                @if (filled($item['src'] ?? null))
                                    <img
                                        src="{{ $item['src'] }}"
                                        alt="{{ ($item['alt'] ?? '') === ($item['caption'] ?? null) ? '' : ($item['alt'] ?? '') }}"
                                        @if (! empty($item['width']) && ! empty($item['height'])) width="{{ $item['width'] }}" height="{{ $item['height'] }}" @endif
                                        loading="lazy"
                                        decoding="async"
                                    >
                                @else
                                    <span class="ui-section-screenshot-gallery-empty" aria-hidden="true"><x-ui.icon name="photo" size="lg" /></span>
                                @endif
                                @if (filled($item['caption'] ?? null))
                                    <figcaption class="ui-section-screenshot-gallery-caption">{{ $item['caption'] }}</figcaption>
                                @endif
                            </figure>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endif
