{{--
    Renk örneği: renkli kutu + token adı + değer. Kutunun rengi `classes` içindeki Tailwind sınıflarından gelir
    (satır içi stil kullanılmaz; sınıf adları çağıran Blade'de tam yazılır ki kaynak taraması bulsun).
    Props: name     token adı (örn. primary)
           value    hex/rgb değeri (TokenCatalog'dan)
           classes  kutu sınıfları (örn. "bg-primary text-primary-foreground")
--}}
@props(['name', 'value' => null, 'classes' => ''])

<figure {{ $attributes->merge(['class' => 'sg-swatch']) }}>
    <div class="sg-swatch-chip {{ $classes }}" aria-hidden="true">Aa</div>
    <figcaption class="sg-swatch-meta">
        <code class="sg-swatch-name">{{ $name }}</code>
        @if (filled($value))
            <span class="sg-swatch-value">{{ $value }}</span>
        @endif
    </figcaption>
</figure>
