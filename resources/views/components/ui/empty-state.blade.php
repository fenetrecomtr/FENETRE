{{--
    Boş durum: içerik/sonuç yokken yönlendirici blok.
    Props:  title        başlık (zorunlu)
            description  açıklama
            icon         Heroicons adı
            as           başlık etiketi (h2-h6 | p; varsayılan h3)
            variant      default (çıplak) | dashed (kesik çizgili kutu) | card (çerçeveli yüzey)
            size         sm | md
            recipe       hazır tarif: first-use (ilk kullanım; `actions` ile ilk adım) | no-results (sonuç yok; süzgeci temizleme eylemi)
                         | error (yüklenemedi; "yeniden dene" eylemi; kök role="alert" olur). İkon ve kesik çizgili kutu varsayılanı tariften gelir.
    Slotlar: varsayılan slot = ek içerik; `actions` slotu = düğme/bağlantı satırı.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'title',
    'description' => null,
    'icon' => null,
    'as' => 'h3',
    'variant' => null,
    'size' => 'md',
    'recipe' => null,
])

@php
    $contract = PrimitiveVariants::for('empty-state');
    $recipe = PrimitiveVariants::optionOrNull('empty-state.recipe', $recipe);
    // Tarif yalnız varsayılanları doldurur; çağıranın verdiği ikon ve varyant korunur.
    $icon ??= $recipe === null ? null : ['first-use' => 'plus-circle', 'no-results' => 'magnifying-glass', 'error' => 'exclamation-triangle'][$recipe];
    $variant = $contract->variant($variant ?? ($recipe === null ? null : 'dashed'));
    $size = $contract->size($size);
    $tag = PrimitiveVariants::option('empty-state.as', $as);
@endphp

<div {{ $attributes->merge(['class' => 'ui-empty', 'data-variant' => $variant, 'data-size' => $size, 'data-recipe' => $recipe, 'role' => $recipe === 'error' ? 'alert' : null]) }}>
    @if (filled($icon))
        <span class="ui-empty-icon"><x-ui.icon :name="$icon" size="lg" /></span>
    @endif
    <{{ $tag }} class="ui-empty-title">{{ $title }}</{{ $tag }}>
    @if (filled($description))
        <p class="ui-empty-description">{{ $description }}</p>
    @endif
    {{ $slot }}
    @isset($actions)
        <div class="ui-empty-actions">{{ $actions }}</div>
    @endisset
</div>
