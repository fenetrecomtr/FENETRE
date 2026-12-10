{{--
    Süreç rayı: başlık altında düğüm noktalı ray ve adım içerikleri; tüm adımlar tek satıra sığıyorsa yatay, sığmıyorsa dikeydir.
    Props: eyebrow      Başlığın üstündeki kısa etiket
           title        Bölüm başlığı (zorunlu)
           description  Bölüm açıklaması
           steps        [['title' => ..., 'description' => ..., 'meta' => 'süre/etiket', 'points' => [...]], ...]
           headingTag   Başlık etiketi: h2 (varsayılan) | h3
           id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
    Slot:  actions      Başlık sütununun altındaki bağlantı grubu (isteğe bağlı)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'steps' => [],
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Bölüm içi alt başlıklar bölüm başlığının bir alt seviyesidir (headingTag="h3" verilince adım başlıkları h4 olur).
    $subTag = SectionHeading::below($tag);
    $titleId = $uid.'-title';
    // Başlığı boş adım atılır; hiç adım kalmazsa bölüm basılmaz.
    $steps = SectionItems::keep($steps, ['title']);
@endphp

@if ($steps !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-process-rail']) }} data-section="process-rail" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-process-rail-inner">
            <div class="ui-section-process-rail-head">
                @if (filled($eyebrow))
                    <p class="ui-section-process-rail-eyebrow">{{ $eyebrow }}</p>
                @endif
                <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}">{{ $title }}</x-ui.heading>
                @if (filled($description))
                    <p class="ui-section-process-rail-description">{{ $description }}</p>
                @endif
                @isset($actions)
                    @if ($actions->isNotEmpty())
                        <div class="ui-section-process-rail-actions">{{ $actions }}</div>
                    @endif
                @endisset
            </div>

            <ol class="ui-section-process-rail-track" data-steps="{{ count($steps) }}" aria-label="{{ __('ds_sections_a.process_label') }}">
                @foreach ($steps as $step)
                    @php $points = $step['points'] ?? []; @endphp
                    <li class="ui-section-process-rail-step">
                        {{-- Düğüm: ray üzerindeki numara; ray çizgisi CSS ile bir sonraki düğüme uzanır. --}}
                        <span class="ui-section-process-rail-node" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div class="ui-section-process-rail-content">
                            <div class="ui-section-process-rail-titlebar">
                                <{{ $subTag }} class="ui-section-process-rail-title">
                                    <span class="ui-sr-only">{{ __('ds_sections_a.step_prefix', ['number' => $loop->iteration]) }} </span>{{ $step['title'] }}
                                </{{ $subTag }}>
                                @if (filled($step['meta'] ?? null))
                                    <span class="ui-section-process-rail-meta">{{ $step['meta'] }}</span>
                                @endif
                            </div>

                            @if (filled($step['description'] ?? null))
                                <p class="ui-section-process-rail-text">{{ $step['description'] }}</p>
                            @endif

                            @if (count($points) > 0)
                                <ul class="ui-section-process-rail-points">
                                    @foreach ($points as $point)
                                        <li><x-ui.icon name="check" size="sm" />{{ $point }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif
