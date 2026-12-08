{{--
    Bölüm başlığı: başlık + açıklama solda, isteğe bağlı eylem ya da seçici sağda (`action` slotu). Katalog, hesap, arama ve blog bölümleri tek başlık kalıbını kullanır.
    Kullanım: <x-ui.section-head :title="$baslik" :description="$aciklama" id="bolum-baslik"><x-slot:action>...</x-slot:action></x-ui.section-head>
    Props: title (zorunlu); description; level 1-6 (varsayılan 2); size xs | sm | base | lg | xl | 2xl (verilmezse başlık bileşeninin düzey varsayılanı);
           id  başlık kimliği (`aria-labelledby` hedefi); actionAlign end (varsayılan; eylem tabana hizalı) | center (eylemin DİKEY hizası)
    Stil: `resources/css/ds/components/patterns.css`.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'title',
    'description' => null,
    'level' => 2,
    'size' => null,
    'id' => null,
    'actionAlign' => 'end',
])

@php
    $actionAlign = DataVariants::option('section-head.actionAlign', $actionAlign);
@endphp

<header {{ $attributes->merge(['class' => 'ui-section-head', 'data-action-align' => $actionAlign]) }}>
    <div class="ui-section-head-body">
        <x-ui.heading :level="$level" :size="$size" :id="$id">{{ $title }}</x-ui.heading>
        @if (filled($description))
            <x-ui.text tone="muted" class="ui-section-head-lede">{{ $description }}</x-ui.text>
        @endif
    </div>
    @isset($action)
        <div class="ui-section-head-action">{{ $action }}</div>
    @endisset
</header>
