{{--
    Logo duvarı: kayan şerit ya da durağan ızgara.
    Kayan şerit (varsayılan): yalnız CSS ile soldan sağa kayar; üzerine gelince/odaklanınca durur. Azaltılmış harekette kayma yoktur,
    logolar durağan ve sarmalanmış bir ızgara olur. Otomatik hareket, JS'siz çalışan duraklat/oynat anahtarıyla durdurulabilir (WCAG 2.2.2).
    Kaydırma döngüsü için ikinci grup kopyadır ve ekran okuyucudan gizlidir.
    Durağan ızgara (`static`): hiç hareket, kopya ve duraklat anahtarı yoktur; logolar sarmalı bir ızgarada durur (az logo ya da hareketin istenmediği sayfalar için).
    Hücre ızgarası (`grid`): logolar ince çizgilerle ayrılmış eşit hücrelerde durur (dar kapta iki, geniş kapta beş sütun); hareket ve kopya yoktur.
    Başlık yalnız ekran okuyucuya okunur; bağlantılı hücrede köşe oku ve üzerine gelince zemin değişimi vardır. Yazı işareti ve görsel logo aynı hücreyi paylaşır.
    Props: title        Şerit üstü kısa başlık (zorunlu; ızgarada yalnız ekran okuyucuya)
           items        [['name' => ..., 'src' => ..., 'alt' => ..., 'href' => ..., 'width' => ..., 'height' => ...], ...]; src yoksa ad yazı işareti olarak çizilir.
                        Ad ve görseli ikisi de boş öğe atılır; hiç öğe kalmazsa bölüm basılmaz. Görsel logolara `width` ve `height` verilirse yer ayrılır
           rows         1 | 2 (2'de liste dönüşümlü bölünür, ikinci satır ters yöne kayar; durağan ızgarada yok sayılır)
           speed        slow | base | fast
           grid         true ise logolar çizgili hücre ızgarasında durur (varsayılan false; static'i de içerir)
           static       true ise kayma yoktur, logolar durağan ızgarada durur (varsayılan false)
           headingTag   Başlık etiketi: h2 (varsayılan) | h3
           id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionVariants')
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'title',
    'items' => [],
    'rows' => 1,
    'speed' => 'base',
    'static' => false,
    'grid' => false,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $speed = SectionVariants::option('logo-wall-marquee.speed', $speed);
    $uid = SectionIds::make($title, $id);
    $titleId = $uid.'-title';
    $pauseId = $uid.'-pause';
    // Ad ve görseli boş öğe atılır; durağan ızgara tek satır ve kopyasızdır.
    $items = array_values(array_filter(SectionItems::keep($items), fn (array $item): bool => filled($item['name'] ?? null) || filled($item['src'] ?? null)));
    $static = $static || $grid;
    $rows = $static ? 1 : (int) $rows;
    $lines = $rows === 2 ? [collect($items)->values()->filter(fn ($i, $k) => $k % 2 === 0)->all(), collect($items)->values()->filter(fn ($i, $k) => $k % 2 === 1)->all()] : [array_values($items)];
@endphp

@if ($items !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-logo-wall-marquee']) }} data-section="logo-wall-marquee" data-variant="{{ $grid ? 'grid' : ($static ? 'static' : 'marquee') }}" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-logo-wall-marquee-inner">
          @if ($grid)
            <x-ui.heading :level="SectionHeading::level($tag)" size="xs" id="{{ $titleId }}" class="ui-sr-only">{{ $title }}</x-ui.heading>

            <ul class="ui-section-logo-wall-marquee-cells" aria-label="{{ __('ds_sections_a.logos_label') }}">
                @foreach ($items as $item)
                    @php
                        $href = $item['href'] ?? null;
                        $cellTag = filled($href) ? 'a' : 'span';
                    @endphp
                    <li>
                        <{{ $cellTag }} class="ui-section-logo-wall-marquee-cell" @if (filled($href)) href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}" @endif>
                            @if (filled($item['src'] ?? null))
                                <img src="{{ $item['src'] }}" alt="{{ $item['alt'] ?? $item['name'] ?? '' }}" @if (filled($item['width'] ?? null)) width="{{ $item['width'] }}" @endif @if (filled($item['height'] ?? null)) height="{{ $item['height'] }}" @endif loading="lazy" decoding="async">
                            @else
                                <span class="ui-section-logo-wall-marquee-word">{{ $item['name'] ?? '' }}</span>
                            @endif
                            @if (filled($href))
                                <x-ui.icon name="arrow-up-right" size="sm" class="ui-section-logo-wall-marquee-go" />
                            @endif
                        </{{ $cellTag }}>
                    </li>
                @endforeach
            </ul>
          @else
            {{-- Başlık satırı: başlık, ince çizgi ve (kayan şeritte) duraklat anahtarı aynı satırdadır; anahtar gizlenince çizgi uzar, düzen kaymaz. --}}
            <div class="ui-section-logo-wall-marquee-head">
                <x-ui.heading :level="SectionHeading::level($tag)" size="xs" tone="muted" id="{{ $titleId }}" class="ui-section-logo-wall-marquee-heading">{{ $title }}</x-ui.heading>

                @unless ($static)
                    {{-- Duraklat/oynat: onay kutusu + etiket; durum :checked ile CSS'e yansır, JS gerekmez. --}}
                    <div class="ui-section-logo-wall-marquee-controls">
                        {{-- Erişilebilir ad sabittir (durum `checked` ile okunur); görünen metin ve ikon yalnız görsel geri bildirimdir. --}}
                        <input type="checkbox" id="{{ $pauseId }}" class="ui-sr-only ui-section-logo-wall-marquee-pause" aria-label="{{ __('ds_sections_a.marquee_pause') }}">
                        <label for="{{ $pauseId }}" class="ui-section-logo-wall-marquee-toggle hit-area chrome">
                            <x-ui.icon name="pause" size="sm" class="ui-section-logo-wall-marquee-icon-pause" />
                            <x-ui.icon name="play" size="sm" class="ui-section-logo-wall-marquee-icon-play" />
                            <span class="ui-section-logo-wall-marquee-label-pause" aria-hidden="true">{{ __('ds_sections_a.marquee_pause') }}</span>
                            <span class="ui-section-logo-wall-marquee-label-play" aria-hidden="true">{{ __('ds_sections_a.marquee_play') }}</span>
                        </label>
                    </div>
                @endunless
            </div>

            @foreach ($lines as $line)
                @continue(count($line) === 0)
                <div class="ui-section-logo-wall-marquee-row" data-speed="{{ $speed }}" data-direction="{{ $loop->index % 2 === 0 ? 'forward' : 'reverse' }}">
                    <div class="ui-section-logo-wall-marquee-track">
                        {{-- İki grup: gerçek liste ve ekran okuyucudan gizli, odaklanamaz kopya (kesintisiz döngü için). --}}
                        @foreach (($static ? [false] : [false, true]) as $isClone)
                            <ul class="ui-section-logo-wall-marquee-group" @if ($isClone) aria-hidden="true" @else aria-label="{{ count($lines) > 1 ? __('ds_sections_a.logos_label_row', ['row' => $loop->parent->iteration, 'total' => count($lines)]) : __('ds_sections_a.logos_label') }}" @endif>
                                @foreach ($line as $item)
                                    @php
                                        $href = $isClone ? null : ($item['href'] ?? null);
                                        $mark = filled($item['src'] ?? null);
                                        $itemTag = filled($href) ? 'a' : 'span';
                                    @endphp
                                    <li>
                                        <{{ $itemTag }} class="ui-section-logo-wall-marquee-mark{{ filled($href) ? ' hit-area' : '' }}" @if (filled($href)) href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}" @endif>
                                            @if ($mark)
                                                <img src="{{ $item['src'] }}" alt="{{ $isClone ? '' : ($item['alt'] ?? $item['name'] ?? '') }}" @if (filled($item['width'] ?? null)) width="{{ $item['width'] }}" @endif @if (filled($item['height'] ?? null)) height="{{ $item['height'] }}" @endif loading="{{ $static ? 'lazy' : 'eager' }}" decoding="async">
                                            @else
                                                {{ $item['name'] ?? '' }}
                                            @endif
                                        </{{ $itemTag }}>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                    </div>
                </div>
            @endforeach
          @endif
        </div>
    </section>
@endif
