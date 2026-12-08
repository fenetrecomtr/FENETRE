{{--
    Sürüm notları: tarihli, etiketli giriş akışı. Her giriş bir sürüm rozeti, tarih ve değişiklik satırlarıdır; değişiklik türü (yeni, iyileştirme,
    düzeltme) rozetle ve metinle belirtilir (renk tek ipucu değildir). Süreç adımı değildir: sıralama yeniden eskiye, verilen sırayla yazılır.

    Kullanım:  <x-ui.section.changelog :title="..." :releases="[['version' => '2.4', 'date' => '2026-11-02', 'changes' => [['type' => 'new', 'text' => '...']]]]" />
    Props:     title        Bölüm başlığı (zorunlu)
               eyebrow      Başlığın üstündeki kısa etiket
               description  Başlık altı açıklama
               releases     Sürüm girişleri (zorunlu): version (zorunlu), date (Carbon/ISO metni; dile göre kısa biçimde yazılır), title (giriş başlığı), summary,
                            changes [[type => new | improved | fixed, text]]; sürümü boş giriş atılır, hiç giriş kalmazsa bölüm basılmaz
               link         Bölüm sağ üst bağlantısı: [label, href]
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
    'releases' => [],
    'link' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    $titleId = $uid.'-title';
    // Giriş başlıkları bölüm başlığının bir alt düzeyidir.
    $subTag = SectionHeading::below($tag);
    $releases = SectionItems::keep($releases, ['version']);
    $dateFormat = __('ds_sections_b.blog_date_format');
    // Değişiklik türü: rozet çeşidi + simge; bilinmeyen tür "iyileştirme" sayılır.
    $types = ['new' => 'soft', 'improved' => 'secondary', 'fixed' => 'outline'];
    $moment = function (mixed $date): ?\Illuminate\Support\Carbon {
        try {
            return blank($date) ? null : \Illuminate\Support\Carbon::parse($date);
        } catch (\Throwable) {
            return null;
        }
    };
@endphp

@if ($releases !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-changelog']) }} data-section="changelog" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-changelog-inner">
            <header class="ui-section-changelog-head">
                <div class="ui-section-changelog-intro">
                    @if (filled($eyebrow))
                        <p class="ui-section-changelog-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}">{{ $title }}</x-ui.heading>
                    @if (filled($description))
                        <p class="ui-section-changelog-description">{{ $description }}</p>
                    @endif
                </div>
                @if ($link)
                    <x-ui.button :href="$link['href']" variant="link" icon-trailing="arrow-right">{{ $link['label'] }}</x-ui.button>
                @endif
            </header>

            <ol class="ui-section-changelog-list">
                @foreach ($releases as $entry)
                    @php
                        $date = $moment($entry['date'] ?? null);
                        $changes = SectionItems::keep($entry['changes'] ?? [], ['text']);
                    @endphp
                    <li class="ui-section-changelog-entry">
                        <article class="ui-section-changelog-article">
                            <div class="ui-section-changelog-meta">
                                <x-ui.badge variant="outline">{{ $entry['version'] }}</x-ui.badge>
                                @if ($date)
                                    <time class="ui-section-changelog-date" datetime="{{ $date->toDateString() }}">{{ $date->isoFormat($dateFormat) }}</time>
                                @endif
                            </div>

                            <div class="ui-section-changelog-body">
                                @if (filled($entry['title'] ?? null))
                                    <x-ui.heading :level="SectionHeading::level($subTag)" size="base">{{ $entry['title'] }}</x-ui.heading>
                                @endif
                                @if (filled($entry['summary'] ?? null))
                                    <p class="ui-section-changelog-summary">{{ $entry['summary'] }}</p>
                                @endif

                                @if ($changes !== [])
                                    <ul class="ui-section-changelog-changes">
                                        @foreach ($changes as $change)
                                            @php $type = isset($types[$change['type'] ?? '']) ? $change['type'] : 'improved'; @endphp
                                            <li class="ui-section-changelog-change">
                                                <x-ui.badge :variant="$types[$type]" size="sm" class="ui-section-changelog-type">{{ __('ds_sections_a.changelog_'.$type) }}</x-ui.badge>
                                                <span>{{ $change['text'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif
