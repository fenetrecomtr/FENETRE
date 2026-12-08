{{--
    Düğme. Kullanım: <x-ui.button variant="outline" size="sm" icon="plus">Ekle</x-ui.button>
                     <x-ui.button href="/yol" variant="ghost">Bağlantı</x-ui.button>   (href verilirse <a> olur)
                     <x-ui.button size="icon" icon="x-mark" label="Kapat" />
    Props: variant  default | secondary | outline | ghost | destructive | link
           size     sm 28px | md 32px | lg 36px | icon | icon-sm | icon-lg (kare; yalnız ikon, `label` zorunlu)
           href     verilirse bağlantı; type düğme türü (varsayılan button, form gönderimi için submit)
           external bağlantıyı yeni sekmede açar (güvenli rel + ekran okuyucu notu; `x-ui.anchor` ile aynı kaynak)
           icon / iconTrailing  Heroicons adı; loading  bekleme durumu (spinner + aria-busy; düğme `disabled` OLMAZ: odak düşmez, tıklamayı
                  `primitives.js` yutar); disabled; full  tam genişlik
           label    yalnız-ikon düğmede erişilebilir ad (aria-label)
           loadingTarget  Livewire eylem/özellik adları ("submit" ya da "submit, attachments"): istek sürerken düğme kilitli ve meşguldür,
                          döndürücü içeriğin üstüne biner. `wire:click` / `wire:submit` tetikleyen düğmede Livewire'ın `data-loading` niteliği de aynı görünümü verir.
    Görsel boyut kompakttır; `hit-area` etkin alanı görünmeden 44x44'e tamamlar.
--}}
@props([
    'variant' => 'default',
    'size' => 'md',
    'href' => null,
    'external' => false,
    'type' => 'button',
    'icon' => null,
    'iconTrailing' => null,
    'loading' => false,
    'disabled' => false,
    'full' => false,
    'label' => null,
    'loadingTarget' => null,
])

@php
    $variant = \App\Support\DesignSystem\ButtonStyle::variant($variant);
    $size = \App\Support\DesignSystem\ButtonStyle::size($size);
    $type = \App\Support\DesignSystem\PrimitiveVariants::option('button.type', $type);
    \App\Support\DesignSystem\ButtonStyle::requireAccessibleName('x-ui.button', $size, $label ?? $attributes->get('aria-label'), strip_tags((string) $slot));
    $isLink = $href !== null;
    // Meşgul düğme devre dışı sayılmaz: odak düşmez, tıklamayı `aria-busy` üzerinden betik yutar. Bağlantıda ise gezinme yine kapanır.
    $inactive = $disabled || ($loading && $isLink);
    // Livewire beklemesi: hedef eylem(ler) ya da yükleme özelliği çalışırken düğme meşgul bildirilir (ikinci tıklama yutulur) ve içeriğin
    // yerine döndürücü çizilir (genişlik değişmez; görünüm `--busy-delay` kadar gecikir).
    $busy = filled($loadingTarget) && ! $isLink
        ? ['wire:target' => $loadingTarget, 'wire:loading.class' => 'is-busy', 'wire:loading.attr' => 'aria-busy']
        : [];
    // Düğme metni 13px olduğundan ikon küçük/orta boyutta kalır; büyük ikon yalnız icon-lg'de.
    $iconSize = ['sm' => 'sm', 'md' => 'sm', 'lg' => 'md', 'icon' => 'md', 'icon-sm' => 'sm', 'icon-lg' => 'lg'][$size];
@endphp

<{{ $isLink ? 'a' : 'button' }}
    {{ $attributes
        ->merge(['class' => \App\Support\DesignSystem\ButtonStyle::CLASSES.' hit-area', 'data-variant' => $variant, 'data-size' => $size])
        ->merge($isLink
            ? [...($inactive ? [] : \App\Support\DesignSystem\SafeHref::attributes($href, $external)), 'aria-disabled' => $inactive ? 'true' : null, 'tabindex' => $inactive ? '-1' : null, 'role' => $inactive ? 'link' : null]
            : ['type' => $type, 'disabled' => $inactive ? true : null])
        ->merge(['data-full' => $full ? true : null, 'aria-busy' => $loading ? 'true' : null, 'aria-label' => $label, ...$busy]) }}
>
    @if ($loading)
        <x-ui.spinner :size="$iconSize === 'lg' ? 'md' : $iconSize" decorative />
    @elseif ($icon)
        <x-ui.icon :name="$icon" :size="$iconSize" />
    @endif
    {{ $slot }}
    @if ($iconTrailing)
        <x-ui.icon :name="$iconTrailing" :size="$iconSize" />
    @endif
    @if ($isLink && $external && ! $inactive)
        <x-ui.external-hint />
    @endif
</{{ $isLink ? 'a' : 'button' }}>
