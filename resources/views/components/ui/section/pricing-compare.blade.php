{{--
    Fiyat karşılaştırma matrisi: plan sütunları + gruplanmış özellik satırları, gerçek <table>.
    Dar ekranda tablo kendi kaydırma alanında kalır (ilk sütun yapışkan); JS gerekmez. Kaydırma alanı SSR'de odaklanabilirdir;
    Alpine `uiTableScroll` (x-ui.table ile aynı davranış) tablo taşmıyorsa gereksiz Tab durağını kaldırır.

    Kullanım:  <x-ui.section.pricing-compare :title="..." :plans="[...]" :groups="[...]" />
    Props:     eyebrow      Başlığın üstündeki kısa etiket
               title        Bölüm başlığı (zorunlu)
               description  Başlık altı açıklama
               plans        Planlar (zorunlu): name, price (adı ya da fiyatı boş plan atılır), period, note, summary, cta [label, href], featured (bool, öne çıkan sütun)
                            note = fiyatın hemen altındaki isteğe bağlı kısa satır (ör. yıllık tasarruf); dar kapta da görünür
               groups       Özellik grupları: [title, rows => [[label, hint, values => [plan sırasına göre true|false|metin]]]]
               note         Tablo altı dipnot (vergi, koşullar vb.)
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
    Hücre değeri: true = dahil (onay ikonu), false/null = dahil değil (çizgi ikonu), metin = olduğu gibi yazılır.
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'plans' => [],
    'groups' => [],
    'description' => null,
    'note' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Adı ya da fiyatı boş plan ve etiketi boş özellik satırı atılır; hiç plan kalmazsa bölüm basılmaz.
    // Atılan planın değer sütunu da atılmalıdır: her plan, süzmeden önceki sırasını `position` ile taşır ve satır değerleri ondan okunur.
    $plans = SectionItems::keep(
        array_map(fn (mixed $plan, int $position): mixed => is_array($plan) ? [...$plan, 'position' => $position] : $plan, array_values($plans), array_keys(array_values($plans))),
        ['name', 'price'],
    );
    $groups = array_map(
        fn (array $group): array => [...$group, 'rows' => SectionItems::keep($group['rows'] ?? [], ['label'])],
        SectionItems::keep($groups),
    );
    $columns = count($plans) + 1;
@endphp

@if ($plans !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-pricing-compare']) }} data-section="pricing-compare" aria-labelledby="{{ $uid }}-title">
        <div class="ui-container">
            <header class="ui-pricing-compare-head">
                @if (filled($eyebrow))
                    <p class="ui-sb-eyebrow">{{ $eyebrow }}</p>
                @endif
                <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>
                @if ($description)
                    <p class="ui-sb-lede">{{ $description }}</p>
                @endif
            </header>

            {{-- Çerçeve: yapışkan sütunun genişliği ve yapışkanlığı tablonun görünür genişliğine (container) bağlıdır. --}}
            <div class="ui-pricing-compare-frame">
            <div class="ui-pricing-compare-scroll" data-responsive="scroll" x-data="uiTableScroll" role="region" tabindex="0" aria-label="{{ __('ds_sections_b.pricing_table', ['title' => $title]) }}">
                <table class="ui-pricing-compare-table" data-plans="{{ count($plans) }}">
                    <caption class="ui-sr-only">{{ $title }}</caption>
                    <thead>
                        <tr>
                            <th scope="col" rowspan="2" class="ui-pricing-compare-corner">{{ __('ds_sections_b.pricing_features') }}</th>
                            {{-- Sütun başlığının erişilebilir adı yalnız plan adı ve öneri işaretidir; fiyat, özet ve çağrı alt satırdadır. --}}
                            @foreach ($plans as $plan)
                                @php($featured = (bool) ($plan['featured'] ?? false))
                                <th scope="col" class="ui-pricing-compare-plan" @if ($featured) data-featured @endif>
                                    @if ($featured)
                                        <x-ui.badge variant="soft" size="sm" class="ui-pricing-compare-flag">{{ __('ds_sections_b.pricing_recommended') }}</x-ui.badge>
                                    @endif
                                    <span class="ui-pricing-compare-name">{{ $plan['name'] }}</span>
                                </th>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach ($plans as $plan)
                                @php($featured = (bool) ($plan['featured'] ?? false))
                                <td class="ui-pricing-compare-offer" @if ($featured) data-featured @endif>
                                    <span class="ui-pricing-compare-price">
                                        {{ $plan['price'] }}
                                        @isset($plan['period'])
                                            <span class="ui-pricing-compare-period">{{ $plan['period'] }}</span>
                                        @endisset
                                    </span>
                                    @if (filled($plan['note'] ?? null))
                                        <span class="ui-pricing-compare-saving">{{ $plan['note'] }}</span>
                                    @endif
                                    @isset($plan['summary'])
                                        <span class="ui-pricing-compare-summary">{{ $plan['summary'] }}</span>
                                    @endisset
                                    @if (filled($plan['cta']['href'] ?? null) && filled($plan['cta']['label'] ?? null))
                                        <x-ui.button :href="$plan['cta']['href']" :variant="$featured ? 'default' : 'outline'" full>{{ $plan['cta']['label'] }}</x-ui.button>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </thead>

                    @foreach ($groups as $group)
                        <tbody>
                            @isset($group['title'])
                                <tr>
                                    <th scope="rowgroup" colspan="{{ $columns }}" class="ui-pricing-compare-group">{{ $group['title'] }}</th>
                                </tr>
                            @endisset
                            @foreach ($group['rows'] ?? [] as $row)
                                <tr>
                                    <th scope="row" class="ui-pricing-compare-feature">
                                        {{ $row['label'] }}
                                        @isset($row['hint'])
                                            <span class="ui-pricing-compare-hint">{{ $row['hint'] }}</span>
                                        @endisset
                                    </th>
                                    @foreach ($plans as $plan)
                                        @php($value = $row['values'][$plan['position']] ?? null)
                                        <td class="ui-pricing-compare-cell" @if ($plan['featured'] ?? false) data-featured @endif>
                                            @if ($value === true)
                                                <x-ui.icon name="check" size="md" class="ui-pricing-compare-yes" />
                                                <span class="ui-sr-only">{{ __('ds_sections_b.pricing_included') }}</span>
                                            @elseif ($value === false || $value === null)
                                                <x-ui.icon name="minus" size="md" class="ui-pricing-compare-no" />
                                                <span class="ui-sr-only">{{ __('ds_sections_b.pricing_not_included') }}</span>
                                            @else
                                                {{ $value }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
            </div>

            @if ($note)
                <p class="ui-pricing-compare-note">{{ $note }}</p>
            @endif
        </div>
    </section>
@endif
