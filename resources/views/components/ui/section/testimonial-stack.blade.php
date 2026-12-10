{{--
    Müşteri alıntıları: ortalı başlık, kaydırdıkça üst üste yığılan kartlar (yapışkan, yalnız CSS; JS gerekmez).
    Props: eyebrow      Başlığın üstündeki kısa etiket
           title        Bölüm başlığı (zorunlu)
           description  Bölüm açıklaması
           items        [['quote' => ..., 'name' => ..., 'role' => ..., 'company' => ..., 'avatar' => görsel adresi], ...]
           headingTag   Başlık etiketi: h2 (varsayılan) | h3
           id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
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
    $titleId = $uid.'-title';
    // Alıntı metni boş öğe atılır; hiç öğe kalmazsa bölüm basılmaz.
    $items = SectionItems::keep($items, ['quote']);
@endphp

@if ($items !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-testimonial-stack']) }} data-section="testimonial-stack" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-testimonial-stack-inner">
            <header class="ui-section-testimonial-stack-head">
                <div class="ui-section-testimonial-stack-intro">
                    @if (filled($eyebrow))
                        <p class="ui-section-testimonial-stack-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}">{{ $title }}</x-ui.heading>
                    @if (filled($description))
                        <p class="ui-section-testimonial-stack-description">{{ $description }}</p>
                    @endif
                </div>
            </header>

            <ol class="ui-section-testimonial-stack-list" aria-label="{{ __('ds_sections_a.testimonials_label') }}">
                @foreach ($items as $item)
                    <li class="ui-section-testimonial-stack-item">
                        {{-- Kart ve künye kalıbı tek alıntı bileşenindendir (x-ui.quote); yığın yalnız yerleşimi (yapışkan, eşit yükseklik) ekler. --}}
                        <x-ui.quote
                            variant="card"
                            class="ui-section-testimonial-stack-card"
                            :author="$item['name'] ?? null"
                            :role="collect([$item['role'] ?? null, $item['company'] ?? null])->filter()->implode(', ') ?: null"
                            :avatar="filled($item['avatar'] ?? null) ? $item['avatar'] : (filled($item['name'] ?? null) ? true : null)"
                        >{{ $item['quote'] }}</x-ui.quote>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif
