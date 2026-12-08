{{--
    Avatar: görsel varsa görsel, yoksa addan türetilen baş harfler (görsel yüklenemezse de altında görünür; JS'siz).
    Kullanım: <x-ui.avatar name="Ada Yılmaz" src="/yol/ada.webp" size="md" />
    Props: name  görünen ad (baş harfler ve erişilebilir ad buradan gelir); src  görsel adresi; size sm 24px | md 32px | lg 40px;
           shape circle | square; tone 0-4 (verilmezse addan türetilir: aynı ad her zaman aynı tonu alır). Ad yoksa genel kullanıcı adı çevirisi kullanılır;
           decorative  adın hemen yanında yazıldığı durumlarda true: ekran okuyucudan gizlenir (role/aria-label yok, aria-hidden).
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'name' => null,
    'src' => null,
    'size' => 'md',
    'shape' => 'circle',
    'tone' => null,
    'decorative' => false,
])

@php
    $size = PrimitiveVariants::for('avatar')->size($size);
    $shape = PrimitiveVariants::option('avatar.shape', $shape);
    $label = filled($name) ? $name : __('ds_primitives.avatar_unknown');
    // En çok iki baş harf: ilk ve son sözcüğün ilk harfi; büyük harf çevirisi dile duyarlıdır (`Initials`).
    $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = $words === [] ? '' : mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : '');
    $initials = \App\Support\DesignSystem\Initials::upper($initials);
    // Görselin içsel boyutu avatar boyut token'larıyla (24/32/40 px) eşleşir.
    $pixels = ['sm' => 24, 'md' => 32, 'lg' => 40][$size];
    // Ton: addan türetilen sabit sıra (0 = nötr); aynı ad her zaman aynı tonu alır.
    $tone = is_numeric($tone) && (int) $tone >= 0 && (int) $tone <= 4 ? (int) $tone : (filled($name) ? crc32(mb_strtolower($name)) % 5 : 0);
@endphp

<span {{ $attributes->merge(['class' => 'ui-avatar', 'data-size' => $size, 'data-shape' => $shape, 'data-tone' => $tone, 'role' => $decorative ? null : 'img', 'aria-label' => $decorative ? null : $label, 'aria-hidden' => $decorative ? 'true' : null]) }}>
    @if ($initials !== '')
        <span aria-hidden="true">{{ $initials }}</span>
    @else
        <x-ui.icon name="user" variant="s" size="sm" />
    @endif
    @if (filled($src))
        {{-- alt boş: avatarın adı kapsayıcıda; görsel yüklenemezse hiçbir şey çizilmez ve baş harfler görünür. --}}
        <img class="ui-avatar-image" src="{{ \App\Support\DesignSystem\SafeHref::clean($src) }}" alt="" loading="lazy" decoding="async" width="{{ $pixels }}" height="{{ $pixels }}">
    @endif
</span>
