{{--
    Site düzeninde hata bloğu: tasarım sistemi bileşenleriyle. Girdi: $error (`App\Site\Errors\ErrorView`).
    Başlık sayfanın tek H1'idir; eylemler (ana sayfa, yeniden dene) ve — 404/410'da — arama kutusu ile ana bölümler eklenir.
    Metinler `ops_errors` (başlık/ileti) ve `site_system_surfaces.errors` (eylemler) dosyalarındadır; yerleşim `site-system.css`.
--}}
<div class="ui-page-body" data-width="reading" data-status="{{ $error->status }}">
    <header class="sys-error-head">
        <x-ui.badge variant="outline">
            <span class="ui-sr-only">{{ __('site_system_surfaces.errors.status_label') }}</span>
            {{ $error->status }}
        </x-ui.badge>

        <x-ui.heading level="1">{{ $error->title }}</x-ui.heading>

        @if (filled($error->message))
            <x-ui.text variant="lead">{{ $error->message }}</x-ui.text>
        @endif

        @if (filled($error->reference))
            <x-ui.text variant="caption">{{ __('ops_errors.reference') }}: <code class="ui-ref">{{ $error->reference }}</code></x-ui.text>
        @endif

        <div class="ui-actions">
            <x-ui.button :href="$error->homeUrl" icon="home">{{ __('site_system_surfaces.errors.home') }}</x-ui.button>

            @if ($error->retryUrl)
                <x-ui.button :href="$error->retryUrl" variant="outline" icon="arrow-path">{{ __('site_system_surfaces.errors.retry') }}</x-ui.button>
            @endif
        </div>
    </header>

    @if ($error->recovery)
        @if ($error->recovery['search'])
            <section class="ui-stack" data-gap="sm" data-rule="top" aria-labelledby="sys-error-search">
                <x-ui.heading level="2" size="base" id="sys-error-search">{{ __('site_system_surfaces.errors.search_title') }}</x-ui.heading>

                <x-ui.form method="get" layout="plain" :action="$error->recovery['search']" role="search">
                    <x-ui.input-group>
                        <x-slot:prefix><x-ui.icon name="magnifying-glass" size="sm" /></x-slot:prefix>
                        <x-ui.input
                            type="search"
                            name="q"
                            required
                            autocomplete="off"
                            enterkeyhint="search"
                            :aria-label="__('site_system_surfaces.errors.search_label')"
                            :placeholder="__('site_system_surfaces.errors.search_placeholder')"
                        />
                        <x-slot:suffix><x-ui.button type="submit" size="sm" variant="ghost">{{ __('site_system_surfaces.errors.search_submit') }}</x-ui.button></x-slot:suffix>
                    </x-ui.input-group>
                </x-ui.form>
            </section>
        @endif

        @if ($error->recovery['sections'] !== [])
            <section class="ui-stack" data-gap="sm" data-rule="top" aria-labelledby="sys-error-sections">
                <x-ui.heading level="2" size="base" id="sys-error-sections">{{ __('site_system_surfaces.errors.sections_title') }}</x-ui.heading>
                <x-ui.text tone="muted">{{ __('site_system_surfaces.errors.sections_hint') }}</x-ui.text>

                <x-ui.list variant="divided">
                    @foreach ($error->recovery['sections'] as $section)
                        <x-ui.list.item :href="$section['href']" :title="$section['label']" />
                    @endforeach
                </x-ui.list>
            </section>
        @endif
    @endif
</div>
