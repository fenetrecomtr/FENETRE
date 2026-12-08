{{--
    Ctrl/Cmd+K komut paleti: tasarım sistemi paletinin site arama ucuna bağlanmış hâli. Ortak sayfa kabuğundan
    (`site.chrome.overlays`) her sayfaya bir kez basılır (`@once`). Üst çubuk ve mobil menü arama bağlantıları
    `data-ui-command-open` taşır (JS yoksa bağlantı arama sayfasına gider). Sayfadan ayrılırken kapanma (bfcache) paletin
    kendisindedir (tasarım sistemi `uiCommand`). Yazarken sonuçlar öneri ucundan (JSON) gelir; boş sorguda üst bar menüsünün (panel
    verisi) ilk hedefleri önerilir: önce kök ögeler, sonra alt bağlantılar (menünün eylem şeridi hariç). Burada sabit hedef ya da sabit metin yoktur.
--}}
@once('site-search-palette')
    @inject('urls', 'App\Site\Routing\SiteUrlGenerator')

    @php
        $menu = collect($chrome['header']['items'] ?? []);
        $nested = $menu->flatMap(fn (array $item): array => [
            ...($item['children'] ?? []),
            ...collect($item['groups'] ?? [])->flatMap(fn (array $group): array => $group['items'])->all(),
        ]);
        $suggestions = $menu->concat($nested)
            ->filter(fn (array $item): bool => filled($item['href'] ?? null) && filled($item['label'] ?? null) && ! ($item['external'] ?? false))
            ->unique('href')
            ->take(8);
    @endphp

    <x-ui.command-palette
        :action="$urls->route('site.search', app()->getLocale())"
        :suggest="$urls->route('site.search.suggest', app()->getLocale())"
        :min-chars="config('site.search.min_chars')"
        :trigger="false"
    >
        @if ($suggestions->isNotEmpty())
            <x-ui.command-group :heading="__('site_search.suggestions')">
                @foreach ($suggestions as $suggestion)
                    <x-ui.command-item :href="$suggestion['href']" :icon="($suggestion['icon'] ?? null) ?: 'arrow-right'">{{ $suggestion['label'] }}</x-ui.command-item>
                @endforeach
            </x-ui.command-group>
        @endif
    </x-ui.command-palette>
@endonce
