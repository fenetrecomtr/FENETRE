{{--
    İskelet (yükleniyor yer tutucusu). Kullanım: <x-ui.skeleton /> · <x-ui.skeleton shape="text" :lines="3" /> · <x-ui.skeleton recipe="card" />
    Boyutu yerleşim kapsayıcısı belirler (sayfa CSS'i yalnız yerleşim yazar); bileşene yardımcı sınıf verilmez.
    Props: shape rect | text | circle; lines  text için satır sayısı (son satır kısa) ve list tarifinde satır sayısı; size  yalnız circle için sm 24px | md 32px | lg 40px;
           recipe  hazır tarif: card (kart yer tutucusu) | list (avatarlı satırlar)
    Ekran okuyucudan gizlidir; yükleme durumunu kapsayıcıda aria-busy="true" ile bildirin.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'shape' => 'rect',
    'lines' => 1,
    'size' => 'md',
    'recipe' => null,
])

@php
    $contract = PrimitiveVariants::for('skeleton');
    $shape = $contract->variant($shape);
    $lines = max(1, (int) $lines);
    $size = $contract->size($size);
    $recipe = PrimitiveVariants::optionOrNull('skeleton.recipe', $recipe);
@endphp

@if ($recipe === 'card')
    {{-- Kart tarifi: görsel alanı + başlık ve iki satır metin. --}}
    <div {{ $attributes->merge(['class' => 'ui-skeleton-recipe', 'data-recipe' => 'card', 'aria-hidden' => 'true']) }}>
        <span class="ui-skeleton" data-shape="rect"></span>
        <span class="ui-skeleton" data-shape="text"></span>
        <span class="ui-skeleton" data-shape="text"></span>
    </div>
@elseif ($recipe === 'list')
    {{-- Liste tarifi: her satırda avatar yuvarlağı + iki satır metin; satır sayısı `lines`. --}}
    <div {{ $attributes->merge(['class' => 'ui-skeleton-recipe', 'data-recipe' => 'list', 'aria-hidden' => 'true']) }}>
        @for ($line = 0; $line < $lines; $line++)
            <div class="ui-skeleton-row">
                <span class="ui-skeleton" data-shape="circle" data-size="md"></span>
                <span class="ui-skeleton-lines"><span class="ui-skeleton" data-shape="text"></span><span class="ui-skeleton" data-shape="text"></span></span>
            </div>
        @endfor
    </div>
@elseif ($shape === 'text' && $lines > 1)
    <div {{ $attributes->merge(['class' => 'ui-skeleton-lines', 'aria-hidden' => 'true']) }}>
        @for ($line = 0; $line < $lines; $line++)
            <span class="ui-skeleton" data-shape="text"></span>
        @endfor
    </div>
@else
    <span {{ $attributes->merge(['class' => 'ui-skeleton', 'data-shape' => $shape, 'data-size' => $shape === 'circle' ? $size : null, 'aria-hidden' => 'true']) }}></span>
@endif
