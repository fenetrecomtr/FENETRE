{{--
    Rakam şeridi: 3-4 büyük rakamın üst çizgili sütunlar olarak yan yana durduğu sosyal kanıt bandı. Defter (`metrics-ledger`) gibi tablo değildir:
    değer öne çıkar, etiket altında yazılır; ekran okuyucu "etiket: değer" çiftlerini tanım listesi olarak okur.

    Kullanım:  <x-ui.section.stats-band :title="..." :items="[['value' => '12.480', 'label' => '...']]" />
    Props:     title        Bölüm başlığı (zorunlu)
               eyebrow      Başlığın üstündeki kısa etiket
               description  Başlık altı açıklama
               items        Göstergeler (zorunlu): value, label (ikisi de zorunlu; biri boşsa öğe atılır), note (değerin altında küçük açıklama);
                            hiç öğe kalmazsa bölüm basılmaz
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'title',
    'eyebrow' => null,
    'description' => null,
    'items' => [],
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    $titleId = $uid.'-title';
    $items = SectionItems::keep($items, ['value', 'label']);
@endphp

@if ($items !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-stats-band']) }} data-section="stats-band" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-stats-band-inner">
            <header class="ui-section-stats-band-head">
                @if (filled($eyebrow))
                    <p class="ui-section-stats-band-eyebrow">{{ $eyebrow }}</p>
                @endif
                <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}">{{ $title }}</x-ui.heading>
                @if (filled($description))
                    <p class="ui-section-stats-band-description">{{ $description }}</p>
                @endif
            </header>

            <dl class="ui-section-stats-band-list">
                @foreach ($items as $item)
                    {{-- DOM sırası etiket (dt), değer (dd), not (dd); görsel sıra ızgara alanlarıyla kurulur: değer üstte, etiket altında, not en altta. --}}
                    <div class="ui-section-stats-band-item">
                        <dt class="ui-section-stats-band-label">{{ $item['label'] }}</dt>
                        <dd class="ui-section-stats-band-figure">{{ $item['value'] }}</dd>
                        @if (filled($item['note'] ?? null))
                            <dd class="ui-section-stats-band-note">{{ $item['note'] }}</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endif
