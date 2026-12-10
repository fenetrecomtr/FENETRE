{{--
    Ctrl/Cmd+K komut paleti: tasarım sistemi paletinin site arama ucuna bağlanmış hâli. Ortak sayfa kabuğundan
    (`site.chrome.overlays`) her sayfaya bir kez basılır (`@once`). Üst çubuk ve mobil menü arama bağlantıları
    `data-ui-command-open` taşır (JS yoksa bağlantı arama sayfasına gider). Sayfadan ayrılırken kapanma (bfcache) paletin
    kendisindedir (tasarım sistemi `uiCommand`). Yazarken sonuçlar öneri ucundan (JSON) gelir; boş sorguda üst bar menüsünün (panel
    verisi) ilk hedefleri önerilir. Uç adresleri ve öneri listesi `SearchSurfaces` (`$chrome['palette']`) içinde hazırlanır; burada sabit hedef,
    sabit metin ya da iş mantığı yoktur.
--}}
@once('site-search-palette')
    <x-ui.command-palette
        :action="$chrome['palette']['action']"
        :suggest="$chrome['palette']['suggest']"
        :min-chars="$chrome['palette']['minChars']"
        :trigger="false"
    >
        @if ($chrome['palette']['suggestions'] !== [])
            <x-ui.command-group :heading="__('site_search.suggestions')">
                @foreach ($chrome['palette']['suggestions'] as $suggestion)
                    <x-ui.command-item :href="$suggestion['href']" :icon="($suggestion['icon'] ?? null) ?: 'arrow-right'">{{ $suggestion['label'] }}</x-ui.command-item>
                @endforeach
            </x-ui.command-group>
        @endif
    </x-ui.command-palette>
@endonce
