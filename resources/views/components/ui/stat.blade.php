{{--
    İstatistik: etiket + büyük sayı + isteğe bağlı değişim. Küçük ölçek: değer en fazla 20px (text-2xl). Grup için stat.group.
    Props:  label        ölçünün adı (zorunlu)
            value        gösterilen değer (zorunlu; biçimlendirilmiş metin)
            description  alt açıklama
            delta        değişim metni (örn. "+12%")
            trend        up | down | flat (okun yönü; yalnız renkle anlatılmaz: ok + ekran okuyucu metni)
            sentiment    positive | negative | neutral (delta rengi: değişimin iyi/kötü olması). Verilmezse yönden türer (up iyi, down kötü);
                         iptal oranı gibi "düşüş iyidir" ölçülerde `trend="down" sentiment="positive"` verin
            value/delta  yerel biçimli metin gelir: `Number::format($n, locale: app()->getLocale())`, `Number::percentage(...)`; işaret eksi için U+2212
            icon         etiket yanında Heroicons adı
            variant      default (çıplak) | card (çerçeveli yüzey)
            tone         success | warning | destructive | info | muted (yalnız `card`: sol kenarda ince durum çizgisi; anlam ikon/metinle de verilmelidir)
            dimmed       true ise sönük zemin ve metin (örn. sayısı sıfır olan kutu; yerinde durur)
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'label',
    'value',
    'description' => null,
    'delta' => null,
    'trend' => null,
    'sentiment' => null,
    'icon' => null,
    'variant' => 'default',
    'tone' => null,
    'dimmed' => false,
])

@php
    $variant = DataVariants::for('stat')->variant($variant);
    $tone = DataVariants::optionOrNull('stat.tone', $tone);
    $trend = DataVariants::optionOrNull('stat.trend', $trend);
    $sentiment = DataVariants::optionOrNull('stat.sentiment', $sentiment) ?? ['up' => 'positive', 'down' => 'negative'][(string) $trend] ?? null;
    $trendIcon = ['up' => 'arrow-trending-up', 'down' => 'arrow-trending-down', 'flat' => 'minus'][(string) $trend] ?? null;
    $trendLabel = ['up' => __('ds_data.trend_up'), 'down' => __('ds_data.trend_down'), 'flat' => __('ds_data.trend_flat')][(string) $trend] ?? null;
@endphp

<dl {{ $attributes->merge(['class' => 'ui-stat', 'data-variant' => $variant, 'data-tone' => $tone, 'data-dimmed' => $dimmed ? 'true' : null]) }}>
    <dt class="ui-stat-label">
        @if (filled($icon))
            <x-ui.icon :name="$icon" size="sm" />
        @endif
        <span>{{ $label }}</span>
    </dt>
    <dd class="ui-stat-value">{{ $value }}</dd>
    @if (filled($delta) || filled($description))
        <dd class="ui-stat-meta">
            @if (filled($delta))
                <span class="ui-stat-delta" data-trend="{{ $trend ?? 'none' }}" @if ($sentiment) data-sentiment="{{ $sentiment }}" @endif>
                    @if ($trendIcon)
                        <x-ui.icon :name="$trendIcon" size="sm" />
                        <span class="ui-sr-only">{{ $trendLabel }}</span>
                    @endif
                    {{ $delta }}
                </span>
            @endif
            @if (filled($description))
                <span class="ui-stat-description">{{ $description }}</span>
            @endif
        </dd>
    @endif
</dl>
