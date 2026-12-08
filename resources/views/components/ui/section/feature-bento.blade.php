{{--
    Özellik bento: asimetrik ızgara; hücreler farklı en/boy kaplar (wide, tall, hero), tonlar ve içerik türleri karışır.
    Props: eyebrow      Başlığın üstündeki kısa etiket
           title        Bölüm başlığı (zorunlu)
           description  Bölüm açıklaması
           items        Hücreler: [['title','description','icon','href','span','tone','points','stat','stat_label'], ...]
                          span: base (1x1) | wide (2x1) | tall (1x2) | hero (2x2); kaplamalar toplamı ızgarayı boşluksuz doldurmazsa
                                bileşen en az değişiklikle ayarlar (BentoLayout), böylece son satırda boşluk kalmaz
                          tone: default | brand | muted
                          points: kısa madde listesi; stat/stat_label: öne çıkan tek değer (hücrenin altında durur; başlık hücrenin ilk metnidir)
           headingTag   Başlık etiketi: h2 (varsayılan) | h3
           id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
    Slot:  actions      Başlık satırının sağındaki bağlantı grubu (isteğe bağlı)
--}}
@use('App\Support\DesignSystem\SectionVariants')
@use('App\Support\DesignSystem\BentoLayout')
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'items' => [],
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Bölüm içi alt başlıklar bölüm başlığının bir alt seviyesidir (as="h3" verilince kartlar h4 olur).
    $subTag = SectionHeading::below($tag);
    // Hücre kaplamaları ızgarayı boşluksuz dolduracak biçimde ayarlanır (bkz. BentoLayout).
    $items = SectionItems::keep($items, ['title']);
    $spans = BentoLayout::close(array_map(
        fn (array $item): string => SectionVariants::option('feature-bento.span', $item['span'] ?? null),
        $items,
    ));
    $titleId = $uid.'-title';
@endphp

@if ($items !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-feature-bento']) }} data-section="feature-bento" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-feature-bento-inner">
            <header class="ui-section-feature-bento-head">
                <div class="ui-section-feature-bento-intro">
                    @if (filled($eyebrow))
                        <p class="ui-section-feature-bento-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}">{{ $title }}</x-ui.heading>
                    @if (filled($description))
                        <p class="ui-section-feature-bento-description">{{ $description }}</p>
                    @endif
                </div>

                @isset($actions)
                    @if ($actions->isNotEmpty())
                        <div class="ui-section-feature-bento-actions">{{ $actions }}</div>
                    @endif
                @endisset
            </header>

            <ul class="ui-section-feature-bento-grid">
                @foreach ($items as $item)
                    @php
                        $span = $spans[$loop->index];
                        $tone = SectionVariants::option('feature-bento.tone', $item['tone'] ?? null);
                        $href = $item['href'] ?? null;
                        $points = $item['points'] ?? [];
                    @endphp
                    <li class="ui-section-feature-bento-cell" data-span="{{ $span }}" data-tone="{{ $tone }}">
                        @if (filled($item['icon'] ?? null))
                            <span class="ui-section-feature-bento-icon"><x-ui.icon :name="$item['icon']" /></span>
                        @endif

                        <{{ $subTag }} class="ui-section-feature-bento-title">
                            @if (filled($href))
                                {{-- Uzatılmış bağlantı: tüm hücre tıklanır, yalnız başlık okunur. --}}
                                <a class="ui-section-feature-bento-link" href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}">{{ $item['title'] ?? '' }}</a>
                            @else
                                {{ $item['title'] ?? '' }}
                            @endif
                        </{{ $subTag }}>

                        @if (filled($item['description'] ?? null))
                            <p class="ui-section-feature-bento-text">{{ $item['description'] }}</p>
                        @endif

                        @if (count($points) > 0)
                            <ul class="ui-section-feature-bento-points">
                                @foreach ($points as $point)
                                    <li><x-ui.icon name="check" size="sm" />{{ $point }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @if (filled($item['stat'] ?? null))
                            <p class="ui-section-feature-bento-stat">
                                <span class="ui-section-feature-bento-stat-value">{{ $item['stat'] }}</span>
                                @if (filled($item['stat_label'] ?? null))
                                    <span class="ui-section-feature-bento-stat-label">{{ $item['stat_label'] }}</span>
                                @endif
                            </p>
                        @endif

                        @if (filled($href))
                            <x-ui.icon name="arrow-up-right" size="sm" class="ui-section-feature-bento-arrow" />
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
