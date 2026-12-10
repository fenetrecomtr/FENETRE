{{--
    Hizmet dizini: çerçevesiz, iki sütunlu kapsül blokları; her blok damga (ikon, yoksa sıra numarası), başlık, açıklama ve etiket çipi taşır ve tek bir bağlantı alanıdır.
    Bağlantılı satırda başlığın yanında yön oku durur (dokunmatikte de bağlantı olduğu belli olur); bağlantının adı başlık, açıklaması ayrı tanımdır.
    Props: eyebrow      Başlığın üstündeki kısa etiket
           title        Bölüm başlığı (zorunlu)
           titleHidden  Başlık yalnız okuyucuya okunur (sayfa başlığını yineliyorsa)
           description  Bölüm açıklaması
           items        Başlığı boş öğe atılır, hiç öğe kalmazsa bölüm basılmaz. [['title' => ..., 'description' => ..., 'href' => ..., 'meta' => ..., 'icon' => heroicon adı], ...]; href yoksa satır düz metindir
           headingTag   Başlık etiketi: h2 (varsayılan) | h3
           id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'titleHidden' => false,
    'description' => null,
    'items' => [],
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    $titleId = $uid.'-title';
    // Başlığı boş öğe atılır; hiç öğe kalmazsa bölüm basılmaz.
    $items = SectionItems::keep($items, ['title']);
@endphp

@if ($items !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-services-index']) }} data-section="services-index" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-services-index-inner">
            <header class="ui-section-services-index-head">
                @if (filled($eyebrow))
                    <p class="ui-section-services-index-eyebrow">{{ $eyebrow }}</p>
                @endif

                <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}" :class="'ui-section-services-index-heading'.($titleHidden ? ' ui-sr-only' : '')">{{ $title }}</x-ui.heading>

                @if (filled($description))
                    <p class="ui-section-services-index-description">{{ $description }}</p>
                @endif
            </header>

            <ul class="ui-section-services-index-list">
                @foreach ($items as $item)
                    @php
                        $href = $item['href'] ?? null;
                        $rowTag = filled($href) ? 'a' : 'div';
                        $rowId = $uid.'-item-'.$loop->iteration;
                        // Satırın adı başlıktır; açıklama ve rozet (meta) bilgisi ek tanım olarak ekran okuyucuya ulaşır.
                        $describedBy = collect([filled($item['description'] ?? null) ? $rowId.'-text' : null, filled($item['meta'] ?? null) ? $rowId.'-meta' : null])->filter()->implode(' ');
                    @endphp
                    <li>
                        <{{ $rowTag }} class="ui-section-services-index-row" @if (filled($href)) href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}" aria-labelledby="{{ $rowId }}-title" @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif @endif>
                            {{-- Damga: modül ikonu, yoksa sıra numarası; süs olduğu için okuyucudan gizlidir. --}}
                            <span class="ui-section-services-index-mark" aria-hidden="true">
                                @if (filled($item['icon'] ?? null))
                                    <x-ui.icon :name="$item['icon']" />
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>
                            <span class="ui-section-services-index-title" id="{{ $rowId }}-title">{{ $item['title'] }}@if (filled($href))<x-ui.icon name="arrow-up-right" size="sm" class="ui-section-services-index-arrow" />@endif</span>
                            @if (filled($item['description'] ?? null))
                                <span class="ui-section-services-index-text" id="{{ $rowId }}-text">{{ $item['description'] }}</span>
                            @endif
                            @if (filled($item['meta'] ?? null))
                                <x-ui.badge variant="outline" class="ui-section-services-index-meta" id="{{ $rowId }}-meta">{{ $item['meta'] }}</x-ui.badge>
                            @endif
                        </{{ $rowTag }}>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
