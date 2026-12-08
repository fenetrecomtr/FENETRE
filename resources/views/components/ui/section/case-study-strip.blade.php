{{--
    Vaka şeridi: yatay zaman çizgisi üzerinde dizili vaka durakları; scroll-snap ile kaydırılır.
    JS'siz tamdır (kaydırma alanı klavyeyle odaklanır, ok tuşlarıyla kayar); JS varsa önceki/sonraki düğmeleri belirir.

    Kullanım:  <x-ui.section.case-study-strip :title="..." :cases="[...]" />
    Props:     eyebrow      Başlığın üstündeki kısa etiket
               title        Bölüm başlığı (zorunlu)
               description  Başlık altı açıklama
               cases        Vakalar (zorunlu): title (boşsa vaka atılır), client, tag, period, metric, metric_label, summary, href
               link         Bölüm sağ üst bağlantısı: [label, href]
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'cases' => [],
    'description' => null,
    'link' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Bölüm içi alt başlıklar bölüm başlığının bir alt seviyesidir (as="h3" verilince kartlar h4 olur).
    $subTag = SectionHeading::below($tag);
    // Başlığı boş vaka atılır; hiç vaka kalmazsa bölüm basılmaz.
    $cases = SectionItems::keep($cases, ['title']);
@endphp

@if ($cases !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-case-study-strip']) }} data-section="case-study-strip" aria-labelledby="{{ $uid }}-title" x-data="scrollStrip" x-on:resize.window="update">
        <div class="ui-container">
            <header class="ui-case-study-strip-head">
                <div>
                    @if (filled($eyebrow))
                        <p class="ui-sb-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>
                    @if ($description)
                        <p class="ui-sb-lede">{{ $description }}</p>
                    @endif
                </div>

                <div class="ui-case-study-strip-tools">
                    {{-- Yalnız JS çalışıp kaydırılacak bir şey varken görünür (data-visible); düğmeler yer tutar, düzen kaymaz. JS yokken gizlidir. --}}
                    <div class="ui-sb-strip-nav" data-visible="false" x-ref="nav">
                        <x-ui.button variant="outline" size="icon" icon="chevron-left" :label="__('ds_sections_b.cases_previous')" x-ref="previousButton" x-on:click="previous" />
                        <x-ui.button variant="outline" size="icon" icon="chevron-right" :label="__('ds_sections_b.cases_next')" x-ref="nextButton" x-on:click="next" />
                    </div>
                    @if ($link)
                        <x-ui.button :href="$link['href']" variant="link" icon-trailing="arrow-right">{{ $link['label'] }}</x-ui.button>
                    @endif
                </div>
            </header>
        </div>

        <div class="ui-case-study-strip-viewport" role="region" tabindex="0" aria-label="{{ __('ds_sections_b.cases_region') }}" x-ref="viewport" x-on:scroll.passive="update">
            <ol class="ui-case-study-strip-track">
                @foreach ($cases as $case)
                    <li class="ui-case-study-strip-stop">
                        <article>
                            @isset($case['period'])
                                <p class="ui-case-study-strip-when">{{ $case['period'] }}</p>
                            @endisset

                            <div class="ui-case-study-strip-body">
                                @isset($case['tag'])
                                    <p class="ui-case-study-strip-tag"><x-ui.badge variant="secondary">{{ $case['tag'] }}</x-ui.badge></p>
                                @endisset
                                <{{ $subTag }} class="ui-case-study-strip-title">{{ $case['title'] }}</{{ $subTag }}>
                                @isset($case['client'])
                                    <p class="ui-case-study-strip-client">{{ $case['client'] }}</p>
                                @endisset

                                @isset($case['metric'])
                                    <p class="ui-case-study-strip-metric">
                                        <span class="ui-case-study-strip-metric-value">{{ $case['metric'] }}</span>
                                        @isset($case['metric_label'])
                                            <span class="ui-case-study-strip-metric-label">{{ $case['metric_label'] }}</span>
                                        @endisset
                                    </p>
                                @endisset

                                @isset($case['summary'])
                                    <p class="ui-case-study-strip-summary">{{ $case['summary'] }}</p>
                                @endisset

                                @isset($case['href'])
                                    <x-ui.button :href="$case['href']" variant="link" icon-trailing="arrow-right" class="ui-case-study-strip-link">
                                        {{ __('ds_sections_b.cases_read') }}
                                        <span class="ui-sr-only">: {{ $case['title'] }}</span>
                                    </x-ui.button>
                                @endisset
                            </div>
                        </article>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif
