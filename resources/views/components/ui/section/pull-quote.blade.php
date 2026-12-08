{{--
    Öne çıkan alıntı: tek, büyük tipografili müşteri görüşü; yanında isteğe bağlı tek bir sonuç rakamı. Çok alıntı için `testimonial-stack`.

    Kullanım:  <x-ui.section.pull-quote :title="..." :quote="..." author="..." role="..." :metric="['value' => '2x', 'label' => '...']" />
    Props:     title        Bölümün erişilebilir adı (zorunlu; yalnız ekran okuyucuya okunur, örn. "Müşteri Görüşü")
               quote        Alıntı metni (zorunlu; boşsa bölüm basılmaz)
               author       Alıntı sahibinin adı
               role         Unvan
               company      Kurum adı (unvanın yanında yazılır)
               avatar       Yazarın küçük görseli (adres); yoksa baş harfli avatar
               metric       Alıntının dayandığı sonuç: [value, label]
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'title',
    'quote' => null,
    'author' => null,
    'role' => null,
    'company' => null,
    'avatar' => null,
    'metric' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    $titleId = $uid.'-title';
    $source = collect([$role, $company])->filter()->implode(', ') ?: null;
    $metric = SectionItems::keep([$metric], ['value', 'label'])[0] ?? null;
@endphp

@if (filled($quote))
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-pull-quote']) }} data-section="pull-quote" data-metric="{{ $metric ? 'true' : 'false' }}" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-pull-quote-inner">
            <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}" class="ui-sr-only">{{ $title }}</x-ui.heading>

            <x-ui.quote variant="plain" class="ui-section-pull-quote-figure" :author="$author" :role="$source" :avatar="filled($avatar) ? $avatar : (filled($author) ? true : null)">{{ $quote }}</x-ui.quote>

            @if ($metric)
                <p class="ui-section-pull-quote-metric">
                    <span class="ui-section-pull-quote-metric-value">{{ $metric['value'] }}</span>
                    <span class="ui-section-pull-quote-metric-label">{{ $metric['label'] }}</span>
                </p>
            @endif
        </div>
    </section>
@endif
