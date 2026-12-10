{{--
    Plan: bir abonelik planının kimliği (ad, özet, öneri rozeti), dahil olanlar, fiyatı ve çağrı eylemleri. İki yerleşim vardır:
    `card` (dikey kart, ızgarada yan yana) ve `row` (yatay satır: kimlik · dahil olanlar · fiyat ve eylem). Aynı veri, aynı sıra.
    Kap listesi `x-ui.plan.group` ile basılır; plan grup dışında kullanılmaz (kart yerleşiminde kök `li`dir).

    Props:  name           Plan adı (zorunlu)
            description    Kısa özet
            layout         card (varsayılan) | row
            featured       Öne çıkarılan plan: vurgu yüzeyi + çizgi + metin rozeti (renk tek ipucu değildir)
            featuredLabel  Rozet metni (varsayılan "Önerilen")
            headingTag     h2 | h3 (varsayılan)
    Slotlar:  default  Dahil olanlar (liste)
              price    Fiyat (`x-ui.price`)
              actions  Çağrı düğmesi ve ayrıntı bağlantısı
--}}
@use('App\Support\DesignSystem\DataVariants')
@use('App\Support\DesignSystem\SectionHeading')

@props([
    'name',
    'description' => null,
    'layout' => 'card',
    'featured' => false,
    'featuredLabel' => null,
    'headingTag' => 'h3',
])

@php
    $layout = DataVariants::option('plan.layout', $layout);
    // Plan başlığının varsayılanı h3'tür (bölüm başlığının altında); geçersiz değer h2'ye değil buna düşer.
    $tag = in_array($headingTag, SectionHeading::TAGS, true) ? $headingTag : 'h3';
    // Kart yerleşimi `plan.group` listesinin (`ul`) öğesidir (kök `li`): plan her zaman `x-ui.plan.group` içinde kullanılır.
    $root = $layout === 'card' ? 'li' : 'article';
@endphp

<{{ $root }} {{ $attributes->merge(['class' => 'ui-plan', 'data-layout' => $layout, 'data-featured' => $featured ? 'true' : null]) }}>
    <div class="ui-plan-head">
        <div class="ui-plan-name">
            <x-ui.heading :level="SectionHeading::level($tag)" size="lg">{{ $name }}</x-ui.heading>
            @if ($featured)
                <x-ui.badge variant="soft" size="sm">{{ $featuredLabel ?? __('ds_sections_b.pricing_recommended') }}</x-ui.badge>
            @endif
        </div>
        @if (filled($description))
            <p class="ui-plan-summary">{{ $description }}</p>
        @endif
    </div>

    @if ($layout === 'card')
        @isset($price)
            {{ $price }}
        @endisset
    @endif

    <div class="ui-plan-body">{{ $slot }}</div>

    <div class="ui-plan-buy">
        @if ($layout === 'row')
            @isset($price)
                {{ $price }}
            @endisset
        @endif
        @isset($actions)
            {{ $actions }}
        @endisset
    </div>
</{{ $root }}>
