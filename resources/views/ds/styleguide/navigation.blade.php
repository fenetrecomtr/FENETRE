{{-- Gezinme bileşenleri kataloğu: üst çubuk, mobil menü, kenar çubuğu, alt sekme çubuğu, sayfa yolu, sayfa başlığı, alt bilgi, dil değiştirici, PWA parçaları. --}}
@extends('ds.styleguide.shell')

@use('App\Support\Lang\Locales')

@section('title', __('ds_styleguide.pages.navigation').' · '.__('ds_styleguide.title'))

@php
    $topics = trans('ds_styleguide.s.topics');
    $groupNames = trans('ds_styleguide.nav_demo.groups');
    $footerGroups = trans('ds_styleguide.nav_demo.footer_groups');
    $icons = ['squares-2x2', 'cube', 'users', 'chart-bar'];

    // Gezinme veri şekli: düz bağlantı, küçük menü (children) ve mega menü (groups) aynı öğe biçimindedir.
    $entry = fn (int $index): array => [
        'label' => $topics[$index]['title'],
        'description' => $topics[$index]['text'],
        'href' => '#header',
        'icon' => $icons[$index],
    ];

    $menuItems = [
        ['label' => $topics[0]['title'], 'href' => '#header', 'active' => true],
        ['label' => $topics[1]['title'], 'children' => [$entry(0), $entry(1), $entry(2)]],
        [
            'label' => $topics[2]['title'],
            'href' => '#header',
            'groups' => [
                ['label' => $groupNames[0], 'items' => [$entry(0), $entry(1)]],
                ['label' => $groupNames[1], 'items' => [$entry(2), $entry(3)]],
                // Görselli öğe "öne çıkan" sütun oluşturur (en sağda, kart olarak).
                ['label' => $groupNames[0], 'items' => [[...$entry(1), 'image' => route('design-system.media', ['name' => 'dashboard'])]]],
            ],
        ],
        ['label' => $topics[3]['title'], 'href' => '#header'],
    ];

    $tabItems = [
        ['label' => $topics[0]['title'], 'href' => '#tabbar', 'icon' => 'home', 'active' => true],
        ['label' => $topics[1]['title'], 'href' => '#tabbar', 'icon' => 'cube'],
        ['label' => $topics[2]['title'], 'href' => '#tabbar', 'icon' => 'users', 'badge' => '3'],
        ['label' => $topics[3]['title'], 'href' => '#tabbar', 'icon' => 'chart-bar'],
    ];

    $sidebarSections = [
        [
            'label' => $groupNames[0],
            'items' => [
                ['label' => $topics[0]['title'], 'href' => '#sidebar', 'icon' => 'home', 'active' => true],
                ['label' => $topics[1]['title'], 'icon' => 'cube', 'children' => [
                    ['label' => $topics[2]['title'], 'href' => '#sidebar'],
                    ['label' => $topics[3]['title'], 'href' => '#sidebar', 'badge' => '2'],
                ]],
            ],
        ],
        [
            'label' => $groupNames[1],
            'items' => [
                ['label' => $topics[3]['title'], 'href' => '#sidebar', 'icon' => 'cog-6-tooth'],
            ],
        ],
    ];

    $footerColumns = [
        ['label' => $footerGroups[0], 'items' => [['label' => $topics[0]['title'], 'href' => '#footer'], ['label' => $topics[1]['title'], 'href' => '#footer']]],
        ['label' => $footerGroups[1], 'items' => [['label' => $topics[2]['title'], 'href' => '#footer'], ['label' => $topics[3]['title'], 'href' => '#footer', 'external' => true]]],
    ];

    $languages = collect(Locales::supported())->map(fn (string $name, string $code): array => [
        'locale' => $code,
        'label' => $name,
        'href' => request()->fullUrlWithQuery(['lang' => $code]),
        'current' => app()->getLocale() === $code,
    ])->values()->all();
@endphp

@section('page')
    {{-- Üst çubuk --}}
    <x-ui.styleguide.specimen id="header" :names="['header', 'nav-item', 'mobile-menu']" :title="__('ds_styleguide.groups.navigation.header')" :description="__('ds_styleguide.notes.header')" bleed>
        <div class="sg-demo-header">
            <x-ui.header :items="$menuItems" home="#header" :brand-label="__('ds_styleguide.s.title')" :sticky="false">
                <x-slot:brand><x-ui.icon name="cube-transparent" /><span class="sg-brand">{{ __('ds_styleguide.s.title') }}</span></x-slot:brand>
                <x-slot:actions>
                    <x-ui.button size="sm" variant="ghost" href="#header">{{ __('ds_styleguide.s.link_text') }}</x-ui.button>
                    <x-ui.button size="sm" href="#header">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
                </x-slot:actions>
                <x-slot:mobile>
                    <x-ui.button full href="#header">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
                </x-slot:mobile>
            </x-ui.header>
        </div>
        {{-- Üst çubuğun parçaları tek başına: menü öğesi ve (dar ekranda görünen) mobil menü. --}}
        <div class="ui-container sg-variants">
            @foreach (['dropdown' => $menuItems[1], 'mega' => $menuItems[2]] as $kind => $menuItem)
                {{-- Başlıkta aynı öğe zaten çizildi: bağlantı farklılaştırılır ki öğenin türetilen kimlikleri sayfada yinelenmesin. --}}
                <nav class="sg-variant" aria-label="{{ __('ds_styleguide.s.menu_variants.'.$kind) }}">
                    <x-ui.text variant="eyebrow">{{ __('ds_styleguide.s.menu_variants.'.$kind) }}</x-ui.text>
                    <ul class="sg-row">
                        <li><x-ui.nav-item :item="[...$menuItem, 'href' => '#menu-'.$kind]" /></li>
                    </ul>
                </nav>
            @endforeach
            <div class="sg-variant sg-demo-header">
                <x-ui.text variant="eyebrow">{{ __('ds_styleguide.s.menu_variants.mobile') }}</x-ui.text>
                <x-ui.mobile-menu :items="$menuItems" :label="__('ds_styleguide.s.menu_variants.mobile')" />
            </div>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Kenar çubuğu --}}
    <x-ui.styleguide.specimen id="sidebar" :names="['sidebar']" :title="__('ds_styleguide.groups.navigation.sidebar')" :description="__('ds_styleguide.notes.sidebar')">
        <div class="sg-demo-sidebar">
            <x-ui.sidebar :sections="$sidebarSections" :label="__('ds_styleguide.nav_demo.sidebar_demo')">
                <x-slot:header><x-ui.text variant="eyebrow">{{ __('ds_styleguide.s.name') }}</x-ui.text></x-slot:header>
            </x-ui.sidebar>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Uygulama kabuğu --}}
    <x-ui.styleguide.specimen id="appshell" :names="['app-shell']" :title="__('ds_styleguide.groups.navigation.appshell')" :description="__('ds_styleguide.notes.appshell')" layout="stack" bleed>
        <div class="sg-demo-appshell" tabindex="0" role="region" aria-label="{{ __('ds_styleguide.labels.demo_of', ['name' => __('ds_styleguide.groups.navigation.appshell')]) }}">
            <x-ui.app-shell>
                <x-slot:sidebar><x-ui.sidebar :sections="$sidebarSections" :label="__('ds_styleguide.nav_demo.sidebar_shell_demo')" /></x-slot:sidebar>
                <div class="ui-container">
                    <x-ui.text>{{ __('ds_styleguide.s.text') }}</x-ui.text>
                </div>
            </x-ui.app-shell>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Hesap ekranı --}}
    <x-ui.styleguide.specimen id="authscreen" :names="['auth-layout', 'auth-visual']" :title="__('ds_styleguide.groups.navigation.authscreen')" :description="__('ds_styleguide.notes.authscreen')" layout="stack" bleed>
        <div class="sg-demo-auth" tabindex="0" role="region" aria-label="{{ __('ds_styleguide.labels.demo_of', ['name' => __('ds_styleguide.groups.navigation.authscreen')]) }}">
            <x-ui.auth-layout :brand="['name' => __('ds_styleguide.s.title'), 'logo' => null, 'home' => '#authscreen']">
                <header class="ui-auth-head">
                    <x-ui.heading level="3" size="xl">{{ __('accounts.login.title') }}</x-ui.heading>
                    <x-ui.text tone="muted">{{ __('accounts.login.intro') }}</x-ui.text>
                </header>
                <x-ui.button full>{{ __('accounts.login.submit') }}</x-ui.button>
                <x-slot:visual>
                    <x-ui.auth-visual :name="__('ds_styleguide.s.title')" :title="__('accounts.visual.title')" :text="__('accounts.visual.text')" :modules="array_column($topics, 'title')" />
                </x-slot:visual>
            </x-ui.auth-layout>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Alt sekme çubuğu --}}
    <x-ui.styleguide.specimen id="tabbar" :names="['tab-bar']" :title="__('ds_styleguide.groups.navigation.tabbar')" :description="__('ds_styleguide.notes.tabbar')">
        <div class="sg-demo-tabbar">
            <x-ui.tab-bar :items="$tabItems" :more="[['label' => $topics[0]['title'], 'href' => '#tabbar', 'icon' => 'cog-6-tooth']]" />
        </div>
    </x-ui.styleguide.specimen>

    {{-- Sayfa yolu --}}
    <x-ui.styleguide.specimen id="breadcrumb" :names="['breadcrumb']" :title="__('ds_styleguide.groups.navigation.breadcrumb')" :description="__('ds_styleguide.notes.breadcrumb')" layout="stack">
        <x-ui.breadcrumb :label="__('ds_styleguide.nav_demo.breadcrumb_label')" :items="[
            ['label' => __('ds.home'), 'href' => '#breadcrumb'],
            ['label' => $topics[0]['title'], 'href' => '#breadcrumb'],
            ['label' => $topics[1]['title'], 'href' => '#breadcrumb'],
            ['label' => $topics[2]['title']],
        ]" />
        <x-ui.breadcrumb separator="chevron" :label="__('ds_styleguide.nav_demo.breadcrumb_label_chevron')" :items="[
            ['label' => __('ds.home'), 'href' => '#breadcrumb'],
            ['label' => $topics[1]['title'], 'href' => '#breadcrumb', 'menu' => [
                ['label' => $topics[0]['title'], 'href' => '#breadcrumb'],
                ['label' => $topics[2]['title'], 'href' => '#breadcrumb'],
            ]],
            ['label' => $topics[2]['title']],
        ]" />
    </x-ui.styleguide.specimen>

    {{-- Sayfa başlığı --}}
    <x-ui.styleguide.specimen id="heading" :names="['page-header', 'iso-scene']" :title="__('ds_styleguide.groups.navigation.heading')" :description="__('ds_styleguide.notes.heading')" layout="stack" bleed>
        <x-ui.page-header :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')" :eyebrow="__('ds_styleguide.s.eyebrow')" as="h2">
            <x-slot:meta><x-ui.badge variant="success">{{ trans('ds_styleguide.s.statuses')[1] }}</x-ui.badge></x-slot:meta>
            <x-slot:actions><x-ui.button size="sm">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button></x-slot:actions>
        </x-ui.page-header>
        <x-ui.page-header variant="muted" align="center" :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')" as="h2" />
        <x-ui.page-header :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')" :breadcrumbs="[['label' => __('ds.home'), 'href' => '#heading'], ['label' => __('ds_styleguide.s.title')]]" :breadcrumb-label="__('ds_styleguide.nav_demo.breadcrumb_label_header')" as="h2">
            <x-slot:actions><x-ui.button>{{ __('ds_styleguide.s.action_continue') }}</x-ui.button></x-slot:actions>
            <x-slot:media>
                <x-ui.iso-scene :core="__('ds_styleguide.s.iso_core')" :nodes="[
                    ['label' => __('ds_styleguide.s.iso_n1'), 'caption' => __('ds_styleguide.s.iso_c1')],
                    ['label' => __('ds_styleguide.s.iso_n2'), 'caption' => __('ds_styleguide.s.iso_c2')],
                    ['label' => __('ds_styleguide.s.iso_n3'), 'caption' => __('ds_styleguide.s.iso_c3')],
                ]" />
            </x-slot:media>
        </x-ui.page-header>
    </x-ui.styleguide.specimen>

    {{-- Başlık sahneleri: sayfa başlığı görsel kolonunun konuya özel düzenleri (iç parçaları `iso-scene/{düzen}`) --}}
    @php($sceneNodes = [
        ['label' => __('ds_styleguide.s.iso_n1'), 'caption' => __('ds_styleguide.s.iso_c1')],
        ['label' => __('ds_styleguide.s.iso_n2'), 'caption' => __('ds_styleguide.s.iso_c2')],
        ['label' => __('ds_styleguide.s.iso_n3'), 'caption' => __('ds_styleguide.s.iso_c3')],
    ])
    <x-ui.styleguide.specimen id="scenes" :names="['iso-scene.dialog', 'iso-scene.letter', 'iso-scene.press', 'iso-scene.skyline', 'iso-scene.steps', 'iso-scene.wall']" :title="__('ds_styleguide.groups.navigation.scenes')" :description="__('ds_styleguide.notes.scenes')" layout="grid">
        @foreach (['dialog', 'letter', 'press', 'skyline', 'steps', 'wall'] as $sceneLayout)
            <x-ui.iso-scene :layout="$sceneLayout" :nodes="$sceneNodes" />
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Alt bilgi --}}
    <x-ui.styleguide.specimen id="footer" :names="['footer']" :title="__('ds_styleguide.groups.navigation.footer')" :description="__('ds_styleguide.notes.footer')" bleed>
        <x-ui.footer
            :columns="$footerColumns"
            :legal="[['label' => $topics[0]['title'], 'href' => '#footer'], ['label' => $topics[1]['title'], 'href' => '#footer']]"
            :social="[['label' => $topics[2]['title'], 'href' => '#footer', 'icon' => 'globe-alt']]"
            :description="__('ds_styleguide.s.text')"
            :copyright="__('ds_styleguide.s.copyright')"
        >
            <x-slot:brand><span class="sg-brand">{{ __('ds_styleguide.s.title') }}</span></x-slot:brand>
        </x-ui.footer>
    </x-ui.styleguide.specimen>

    {{-- Dil değiştirici --}}
    <x-ui.styleguide.specimen id="language" :names="['language-switcher']" :title="__('ds_styleguide.groups.navigation.language')" :description="__('ds_styleguide.notes.language')">
        <x-ui.language-switcher :items="$languages" align="start" />
        <x-ui.language-switcher :items="$languages" variant="list" :label="__('ds_styleguide.nav_demo.language_label')" />
        <x-ui.language-switcher :items="$languages" placement="top" align="start" />
    </x-ui.styleguide.specimen>

    {{-- Duyuru bandı --}}
    <x-ui.styleguide.specimen id="announcement" :names="['announcement-bar']" :title="__('ds_styleguide.groups.navigation.announcement')" :description="__('ds_styleguide.notes.announcement')" layout="stack" bleed>
        <x-ui.announcement-bar :text="__('ds_styleguide.nav_demo.announcement')" href="#announcement" dismissible announcement-id="sg-announcement" :label="__('ds_styleguide.nav_demo.announcement_linked')" :dismiss-label="__('ds.close')" />
        <x-ui.announcement-bar :text="__('ds_styleguide.nav_demo.announcement')" :label="__('ds_styleguide.nav_demo.announcement_plain')" />
    </x-ui.styleguide.specimen>

    {{-- PWA parçaları --}}
    <x-ui.styleguide.specimen id="pwa" :names="['install-prompt', 'status-banner', 'skip-link', 'consent-banner', 'language-suggestion']" layout="stack" :title="__('ds_styleguide.groups.navigation.pwa')" :description="__('ds_styleguide.notes.pwa')">
        <x-ui.skip-link target="pwa" />
        <x-ui.list variant="divided" class="sg-fill">
            @foreach (trans('ds_styleguide.nav_demo.pwa') as $item)
                <x-ui.list.item :title="$item['title']" :description="$item['text']" :icon="['arrow-down-tray', 'signal-slash', 'arrow-uturn-right', 'shield-check', 'language'][$loop->index]" />
            @endforeach
        </x-ui.list>
        <x-ui.button variant="outline" icon="arrow-down-tray" data-install-trigger hidden>{{ __('ds_styleguide.s.action_install') }}</x-ui.button>
        <x-ui.install-prompt :name="__('ds_styleguide.s.title')" />
        <x-ui.status-banner />
        {{-- Onay bandı ve dil önerisi yalnız JS ve çerez kararıyla görünür; rehberde önizleme kipiyle (JS'siz, akışta) çizilir. --}}
        <x-ui.consent-banner
            preview
            cookie="sg-consent"
            :policy-href="'#pwa'"
            :title="__('site_chrome.consent.title')"
            :description="__('site_chrome.consent.description')"
            :accept="__('site_chrome.consent.accept')"
            :decline="__('site_chrome.consent.decline')"
            :policy="__('site_chrome.consent.policy')"
        />
        <x-ui.language-suggestion preview cookie="sg-language" :default="app()->getLocale()" :items="collect($languages)->reject(fn (array $language): bool => $language['current'])->take(2)->values()->all()" />
    </x-ui.styleguide.specimen>
@endsection
