{{--
    Gösterge defteri: muhasebe defteri biçiminde sayılar. Açıklama sütunu ve en az dört satır (ya da toplam) varsa gerçek bir tablodur:
    etiket, açıklama ve sağa hizalı tabular değer sütunları, ince satır çizgileri ve çift çizgili toplam satırı. Daha az içerik
    tabloyu boş gösterir; o durumda değerler yan yana akan sıkışık tanım listesidir (`data-mode="compact"`).
    Props: eyebrow      Başlığın üstündeki kısa etiket
           title        Bölüm başlığı (zorunlu)
           description  Bölüm açıklaması
           caption      Tablo başlığı (yalnız ekran okuyucuya okunur, görsel olarak gizli; görünür başlık section başlığıdır); yoksa title kullanılır
           headers      Sütun başlıkları: [metric, detail, value]; boşsa varsayılan çeviriler
           rows         [['label','note','value','unit','trend' => up|down|flat, 'sentiment' => positive|negative|neutral], ...]; etiketi boş satır atılır.
                        `sentiment` eğilimin iyi mi kötü mü olduğunu söyler (renk buradan, ok yönü `trend`'den gelir); verilmezse yükseliş olumlu, düşüş olumsuz sayılır
           total        Alt toplam satırı: ['label','note','value','unit'] (isteğe bağlı)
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
    'caption' => null,
    'headers' => [],
    'rows' => [],
    'total' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    $titleId = $uid.'-title';
    // Etiketi boş satır atılır; hiç satır (ve toplam) kalmazsa bölüm basılmaz.
    $rows = SectionItems::keep($rows, ['label']);
    $total = is_array($total) && filled($total['label'] ?? null) ? $total : null;
    $columns = [
        $headers[0] ?? __('ds_sections_a.ledger_metric'),
        $headers[1] ?? __('ds_sections_a.ledger_detail'),
        $headers[2] ?? __('ds_sections_a.ledger_value'),
    ];
    // Açıklama sütunu yalnız en az bir satırda (ya da toplamda) açıklama varsa çizilir; boş sütun bırakılmaz.
    $hasNotes = collect($rows)->contains(fn ($row) => filled($row['note'] ?? null)) || filled($total['note'] ?? null);
    $ledger = is_array($total) || ($hasNotes && count($rows) >= 4);
    $trendIcons = ['up' => 'arrow-trending-up', 'down' => 'arrow-trending-down', 'flat' => 'minus'];
    $trendLabels = ['up' => __('ds_sections_a.trend_up'), 'down' => __('ds_sections_a.trend_down'), 'flat' => __('ds_sections_a.trend_flat')];
    // Eğilim yönü ile değer yargısı ayrıdır: yanıt süresi düşerken olumludur. Yargı verilmezse yükseliş olumlu, düşüş olumsuz sayılır.
    $sentiments = ['positive', 'negative', 'neutral'];
    $judge = function (array $row) use ($sentiments): array {
        $trend = $row['trend'] ?? null;
        $sentiment = in_array($row['sentiment'] ?? null, $sentiments, true)
            ? $row['sentiment']
            : match ($trend) { 'up' => 'positive', 'down' => 'negative', default => 'neutral' };

        return [$trend, $sentiment];
    };
    $trendLabel = fn (string $trend, string $sentiment): string => $trendLabels[$trend]
        .($sentiment === 'neutral' ? '' : ' ('.__('ds_sections_a.sentiment_'.$sentiment).')');
@endphp

@if ($rows !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-metrics-ledger']) }} data-section="metrics-ledger" data-mode="{{ $ledger ? 'ledger' : 'compact' }}" aria-labelledby="{{ $titleId }}">
        <div class="ui-container ui-section-metrics-ledger-inner">
            <header class="ui-section-metrics-ledger-head">
                @if (filled($eyebrow))
                    <p class="ui-section-metrics-ledger-eyebrow">{{ $eyebrow }}</p>
                @endif
                <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $titleId }}">{{ $title }}</x-ui.heading>
                @if (filled($description))
                    <p class="ui-section-metrics-ledger-description">{{ $description }}</p>
                @endif
            </header>

            @if (! $ledger)
                <dl class="ui-section-metrics-ledger-compact">
                    @foreach ($rows as $row)
                        @php [$trend, $sentiment] = $judge($row); @endphp
                        <div class="ui-section-metrics-ledger-item">
                            <dt>
                                {{ $row['label'] ?? '' }}
                                @if (filled($row['note'] ?? null))
                                    <span class="ui-section-metrics-ledger-item-note">{{ $row['note'] }}</span>
                                @endif
                            </dt>
                            <dd class="ui-section-metrics-ledger-value">
                                @if ($trend !== null && isset($trendIcons[$trend]))
                                    <x-ui.icon :name="$trendIcons[$trend]" size="sm" class="ui-section-metrics-ledger-trend" data-trend="{{ $trend }}" data-sentiment="{{ $sentiment }}" :label="$trendLabel($trend, $sentiment)" />
                                @endif
                                <span class="ui-section-metrics-ledger-figure">{{ $row['value'] ?? '' }}</span>
                                @if (filled($row['unit'] ?? null))
                                    <span class="ui-section-metrics-ledger-unit">{{ $row['unit'] }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @else
            <table class="ui-section-metrics-ledger-table">
                <caption class="ui-sr-only">{{ $caption ?: $title }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $columns[0] }}</th>
                        @if ($hasNotes)
                            <th scope="col" class="ui-section-metrics-ledger-col-note">{{ $columns[1] }}</th>
                        @endif
                        <th scope="col" class="ui-section-metrics-ledger-col-value">{{ $columns[2] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php [$trend, $sentiment] = $judge($row); @endphp
                        <tr>
                            <th scope="row" class="ui-section-metrics-ledger-label">
                                <span class="ui-section-metrics-ledger-index" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span>{{ $row['label'] ?? '' }}</span>
                                {{-- Dar ekranda açıklama etiketin altına iner (sütun gizlenir). --}}
                                @if (filled($row['note'] ?? null))
                                    <span class="ui-section-metrics-ledger-note-inline">{{ $row['note'] }}</span>
                                @endif
                            </th>
                            @if ($hasNotes)
                                <td class="ui-section-metrics-ledger-note">{{ $row['note'] ?? '' }}</td>
                            @endif
                            <td class="ui-section-metrics-ledger-value">
                                @if ($trend !== null && isset($trendIcons[$trend]))
                                    <x-ui.icon :name="$trendIcons[$trend]" size="sm" class="ui-section-metrics-ledger-trend" data-trend="{{ $trend }}" data-sentiment="{{ $sentiment }}" :label="$trendLabel($trend, $sentiment)" />
                                @endif
                                <span class="ui-section-metrics-ledger-figure">{{ $row['value'] ?? '' }}</span>
                                @if (filled($row['unit'] ?? null))
                                    <span class="ui-section-metrics-ledger-unit">{{ $row['unit'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                @if (is_array($total))
                    <tfoot>
                        <tr>
                            <th scope="row" class="ui-section-metrics-ledger-label">{{ $total['label'] ?? '' }}</th>
                            @if ($hasNotes)
                                <td class="ui-section-metrics-ledger-note">{{ $total['note'] ?? '' }}</td>
                            @endif
                            <td class="ui-section-metrics-ledger-value">
                                <span class="ui-section-metrics-ledger-figure">{{ $total['value'] ?? '' }}</span>
                                @if (filled($total['unit'] ?? null))
                                    <span class="ui-section-metrics-ledger-unit">{{ $total['unit'] }}</span>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
            @endif
        </div>
    </section>
@endif
