{{--
    Bölüm girişi: üst etiket, başlık ve kısa metin; içerik bloklarının arasına giren sakin ayraç başlığıdır.

    Kullanım:  <x-ui.section.intro :title="..." :eyebrow="..." :description="..." />
    Props:     title        Bölüm başlığı (zorunlu)
               eyebrow      Başlığın üstündeki kısa etiket
               description  Başlık altı metin
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')

@props([
    'title',
    'eyebrow' => null,
    'description' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
@endphp

<section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-intro']) }} data-section="intro" aria-labelledby="{{ $uid }}-title">
    <div class="ui-container ui-section-intro-inner">
        @if (filled($eyebrow))
            <p class="ui-section-intro-eyebrow">{{ $eyebrow }}</p>
        @endif

        <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>

        @if (filled($description))
            <p class="ui-section-intro-text">{{ $description }}</p>
        @endif
    </div>
</section>
