{{--
    Hero (manifesto): sütunsuz, yoğun tipografik akış. Solda dar bir "künye" kenar boşluğu, sağda başlık, giriş ve numaralı tek paragraf akışı.
    Props: eyebrow      Kenar boşluğunun üstündeki kısa etiket
           title        Başlık metni (zorunlu)
           description  Giriş cümlesi
           clauses      Akış cümleleri: string listesi; her biri CSS sayacıyla numaralanıp aynı paragrafta art arda akar
           meta         Künye satırları: [['label' => ..., 'value' => ...], ...]
           headingTag   Başlık etiketi: h1 (varsayılan) | h2 | h3
           id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
    Slot:  actions      Bağlantı/düğme grubu (isteğe bağlı)
--}}
@use('App\Support\DesignSystem\SectionVariants')
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'clauses' => [],
    'meta' => [],
    'headingTag' => 'h1',
    'id' => null,
])

@php
    $tag = SectionVariants::option('hero-manifesto.headingTag', $headingTag);
    $uid = SectionIds::make($title, $id);
    $titleId = $uid.'-title';
    // Boş cümle ve boş künye satırı atılır.
    $clauses = array_values(array_filter($clauses, fn (mixed $clause): bool => filled($clause)));
    $meta = SectionItems::keep($meta, ['label', 'value']);
@endphp

<section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-hero-manifesto']) }} data-section="hero-manifesto" aria-labelledby="{{ $titleId }}">
    <div class="ui-container ui-section-hero-manifesto-inner">
        {{-- Künye: etiket ve ölçülebilir kısa bilgiler; dar ekranda başlığın üstüne yatar. --}}
        @if (filled($eyebrow) || count($meta) > 0)
            <div class="ui-section-hero-manifesto-margin">
                @if (filled($eyebrow))
                    <p class="ui-section-hero-manifesto-eyebrow">{{ $eyebrow }}</p>
                @endif

                @if (count($meta) > 0)
                    <dl class="ui-section-hero-manifesto-meta">
                        @foreach ($meta as $row)
                            <div class="ui-section-hero-manifesto-meta-row">
                                <dt>{{ $row['label'] ?? '' }}</dt>
                                <dd>{{ $row['value'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        @endif

        <div>
            <x-ui.heading :level="SectionHeading::level($tag)" size="2xl" id="{{ $titleId }}" class="ui-section-hero-manifesto-heading">{{ $title }}</x-ui.heading>

            @if (filled($description))
                <p class="ui-section-hero-manifesto-lead">{{ $description }}</p>
            @endif

            @if (count($clauses) > 0)
                {{-- Tek paragraf akışı: cümleler aralıksız art arda gelir; numaralar CSS sayacıdır (metne karışmaz, kopyalamada ve okuyucuda çıkmaz). --}}
                <p class="ui-section-hero-manifesto-flow">
                    @foreach ($clauses as $clause)
                        <span class="ui-section-hero-manifesto-clause">{{ $clause }}</span>{{ ' ' }}
                    @endforeach
                </p>
            @endif

            @isset($actions)
                @if ($actions->isNotEmpty())
                    <div class="ui-section-hero-manifesto-actions">{{ $actions }}</div>
                @endif
            @endisset
        </div>
    </div>
</section>
