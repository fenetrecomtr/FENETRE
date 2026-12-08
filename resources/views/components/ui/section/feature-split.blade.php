{{--
    Metin + görsel (editoryal ayrım): iki sütun; görselin tarafı editör seçimidir. Görsel yoksa maddeler ikinci sütunda sakin bir yüzeyde durur;
    görsel de madde de yoksa metin tek sütunda kalır.

    Kullanım:  <x-ui.section.feature-split :title="..." :description="..." :bullets="[...]" :image="[...]" position="left" />
    Props:     title        Bölüm başlığı (zorunlu)
               description  Başlık altı metin
               bullets      Madde metinleri (düz metin dizisi); görsel varsa metnin altında, yoksa sağdaki yüzeyde
               image        Görsel: [src, alt, width, height, srcset, sizes, priority]; verilmezse görselsiz yerleşim. `priority` true ise görsel ilk ekrandadır: hemen yüklenir
                            (fetchpriority=high), varsayılan tembel yüklenir; `srcset` + `sizes` küçük ekrana küçük görsel indirir
               position     Görselin tarafı: right (varsayılan) | left (yalnız geniş ekranda sola geçer)
               actions      Eylemler (bkz. shared/b-actions)
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionVariants')
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')

@props([
    'title',
    'description' => null,
    'bullets' => [],
    'image' => null,
    'position' => 'right',
    'actions' => [],
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    $position = SectionVariants::option('feature-split.position', $position);
    $hasSecond = $image !== null || count($bullets) > 0;
@endphp

<section
    id="{{ $uid }}"
    {{ $attributes->merge(['class' => 'ui-section-feature-split']) }}
    data-section="feature-split"
    data-media="{{ $image ? 'image' : 'none' }}"
    data-image-position="{{ $position }}"
    data-layout="{{ $hasSecond ? 'split' : 'single' }}"
    aria-labelledby="{{ $uid }}-title"
>
    <div class="ui-container ui-section-feature-split-inner">
        <div class="ui-section-feature-split-copy">
            <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>

            @if (filled($description))
                <p class="ui-section-feature-split-text">{{ $description }}</p>
            @endif

            {{-- Görsel varsa maddeler metnin altında; yoksa sağdaki yüzeyde. --}}
            @if ($image && count($bullets) > 0)
                <ul class="ui-section-feature-split-bullets">
                    @foreach ($bullets as $bullet)
                        <li><x-ui.icon name="check" size="sm" />{{ $bullet }}</li>
                    @endforeach
                </ul>
            @endif

            <x-ui.section.shared.b-actions :actions="$actions" />
        </div>

        @if ($image)
            <figure class="ui-section-feature-split-figure">
                <div class="ui-section-feature-split-frame">
                    <img
                        src="{{ $image['src'] }}"
                        alt="{{ $image['alt'] ?? '' }}"
                        @if (! empty($image['width']) && ! empty($image['height'])) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif
                        @isset($image['srcset']) srcset="{{ $image['srcset'] }}" sizes="{{ $image['sizes'] ?? '(min-width: 64rem) 50vw, 100vw' }}" @endisset
                        @if ($image['priority'] ?? false) fetchpriority="high" @else loading="lazy" @endif
                        decoding="async"
                    >
                </div>
            </figure>
        @elseif (count($bullets) > 0)
            <ul class="ui-section-feature-split-panel">
                @foreach ($bullets as $bullet)
                    <li><x-ui.icon name="check" size="sm" />{{ $bullet }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
