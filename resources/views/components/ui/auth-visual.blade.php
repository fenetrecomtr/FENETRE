{{--
    Hesap ekranının görsel paneli: markaya özel olmayan, koddan çizilen özgün kompozisyon. Ortada marka düğümü, ince
    bağlantı çizgileriyle gerçek modül adları; altta ve üstte veri taşımayan lisans ve fatura iskeletleri. Çizim
    süsdür (`aria-hidden`); başlık ve metin okunur. Hareket yalnız hareket azaltma istenmediğinde vardır.
    Kullanım: <x-ui.auth-visual :name="$brand['name']" :title="..." :text="..." :modules="$names" />
    Props: name     marka adı (düğümde baş harfleri)
           title    panel başlığı; text  kısa açıklama
           modules  en çok beş modül adı (boşsa düğüm tek başınadır)
--}}
@props(['name', 'title', 'text' => null, 'modules' => []])

@php
    $initials = \App\Support\DesignSystem\Initials::upper(collect(preg_split('/[\s.\-_]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))->take(2)->map(fn (string $word): string => mb_substr($word, 0, 1))->implode(''));
    // Bağlantı uçları, 400x320 çizim alanında; modül etiketleri aynı sırayla yerleşir.
    $anchors = [[72, 64], [328, 52], [348, 188], [276, 280], [64, 232]];
    $nodes = array_slice(array_values($modules), 0, count($anchors));
@endphp

<div {{ $attributes->class(['ui-auth-visual']) }}>
    <div class="ui-auth-stage" aria-hidden="true">
        <svg class="ui-auth-wires" viewBox="0 0 400 320" preserveAspectRatio="none" focusable="false">
            <circle cx="200" cy="160" r="74" />
            <circle cx="200" cy="160" r="122" />
            @foreach ($anchors as $index => [$x, $y])
                <path d="M200 160 C {{ (200 + $x) / 2 }} 160, {{ (200 + $x) / 2 }} {{ $y }}, {{ $x }} {{ $y }}" @class(['ui-auth-wire' => $index < count($nodes)]) />
            @endforeach
        </svg>

        <span class="ui-auth-core">{{ $initials }}</span>

        @foreach ($nodes as $index => $module)
            <span class="ui-auth-node" data-slot="{{ $index + 1 }}"><span class="ui-auth-dot"></span>{{ $module }}</span>
        @endforeach

        <div class="ui-auth-slip" data-kind="license">
            <x-ui.icon name="key" size="sm" />
            <span class="ui-auth-slip-label">{{ __('accounts.visual.license') }}</span>
            <span class="ui-auth-slip-keys"><i></i><i></i><i></i><i></i></span>
        </div>

        <div class="ui-auth-slip" data-kind="invoice">
            <x-ui.icon name="document-check" size="sm" />
            <span class="ui-auth-slip-label">{{ __('accounts.visual.invoice') }}</span>
            <span class="ui-auth-slip-lines"><i></i><i></i></span>
        </div>
    </div>

    <div class="ui-auth-caption">
        <x-ui.badge size="sm" variant="outline"><x-ui.icon name="lock-closed" size="sm" />{{ __('accounts.visual.secure') }}</x-ui.badge>
        <p class="ui-auth-title">{{ $title }}</p>
        @if (filled($text))
            <p class="ui-auth-text">{{ $text }}</p>
        @endif
    </div>
</div>
