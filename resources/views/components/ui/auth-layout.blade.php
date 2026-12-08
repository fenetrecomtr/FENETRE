{{--
    Hesap ekranı düzeni: solda marka, dil seçici ve ortalanmış dar form sütunu; lg ve üstünde sağda görsel panel.
    lg altında yalnız form sütunu vardır. Site üst barı ve sekme çubuğu basılmaz: ekran tek işe odaklanır.
    Kullanım: <x-ui.auth-layout :brand="$chrome['brand']" :languages="$chrome['languages']"> form <x-slot:visual>...</x-slot:visual> </x-ui.auth-layout>
    Props: brand      {name, logo, home}: marka adı, logo adresi ve ana sayfa (panel verisi)
           languages  `x-ui.language-switcher` girdileri
           legal      alt satırdaki yasal bağlantılar [{label, href}]
    Slotlar: varsayılan = form sütunu içeriği; visual = sağ panel
--}}
@props(['brand', 'languages' => [], 'legal' => []])

<div {{ $attributes->class(['ui-auth']) }}>
    <div class="ui-auth-column">
        <div class="ui-auth-bar">
            <a class="ui-auth-brand hit-area chrome" href="{{ \App\Support\DesignSystem\SafeHref::clean($brand['home']) }}">
                <x-ui.brand :name="$brand['name']" :logo="$brand['logo'] ?? null" />
            </a>
            <div class="ui-auth-actions">
                <x-ui.button :href="\App\Support\DesignSystem\SafeHref::clean($brand['home'])" variant="ghost" size="sm" icon="arrow-left">{{ __('accounts.common.back_home') }}</x-ui.button>
                <x-ui.language-switcher :items="$languages" />
            </div>
        </div>

        <div class="ui-auth-body">
            <div class="ui-auth-form">{{ $slot }}</div>
        </div>

        @if ($legal !== [])
            <ul class="ui-auth-legal">
                @foreach ($legal as $item)
                    @if (filled($item['href'] ?? null))
                        <li><x-ui.link :href="$item['href']" variant="muted">{{ $item['label'] }}</x-ui.link></li>
                    @endif
                @endforeach
            </ul>
        @endif
    </div>

    @isset($visual)
        <div class="ui-auth-aside">{{ $visual }}</div>
    @endisset
</div>
