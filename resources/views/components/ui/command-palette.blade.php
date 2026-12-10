{{--
    Command palette (Ctrl/Cmd+K): yalnız ARAYÜZ. Sonuçlar sunucudan gelir (suggest JSON uç noktası); arama mantığı yoktur.
    JS'siz yedek: tetikleyici, tam arama sayfasına giden normal bir bağlantıdır; palet JS ile açılır.
    Kullanım:  <x-ui.command-palette :action="route('site.search', ...)" :suggest="route('site.search.suggest', ...)">
                   <x-ui.command-group heading="Hızlı Bağlantılar">
                       <x-ui.command-item href="/iletisim" icon="envelope">İletişim</x-ui.command-item>
                   </x-ui.command-group>
               </x-ui.command-palette>
    Props:     action     tam arama sayfası URL'si (form action; GET ?q=) ve JS'siz bağlantı hedefi (zorunlu)
               suggest    anlık öneri JSON uç noktası: { status, hits: [{ type_label, title, title_html, excerpt_html, url }] }
               name       arama parametresi adı (varsayılan q)
               minChars   öneri istemek için en az karakter (varsayılan 2)
               id         dialog id değeri (varsayılan command-palette)
               trigger    false ise kendi tetikleyicisini basmaz; sayfadaki başka öğe `data-ui-command-open` ile açar
    Slot:      boş sorguda gösterilen statik öğeler (command-group / command-item)
    Dış tetikleyici sözleşmesi: <a href="{arama}" data-ui-command-open>…</a> (JS yoksa bağlantı olarak çalışır); palet
    kapanınca odak tetikleyiciye, tetikleyici kapanan mobil menüdeyse menü düğmesine döner.
--}}
@props([
    'action',
    'suggest' => null,
    'name' => 'q',
    'minChars' => 2,
    'id' => 'command-palette',
    'trigger' => true,
])

@php
    $listId = $id.'-list';
    $statusId = $id.'-status';
    $safeAction = \App\Support\DesignSystem\SafeHref::clean($action);
@endphp

<div
    {{ $attributes->class(['ui-command-root']) }}
    x-data="uiCommand"
    @if ($suggest) data-suggest-url="{{ \App\Support\DesignSystem\SafeHref::clean($suggest) }}" @endif
    data-min-chars="{{ $minChars }}"
    data-loading-label="{{ __('ds_overlays.command_loading') }}"
    data-empty-label="{{ __('ds_overlays.command_empty') }}"
    data-error-label="{{ __('ds_overlays.command_error') }}"
    data-all-label="{{ __('ds_overlays.command_all_results') }}"
>
    @if ($trigger)
        <a href="{{ $safeAction }}" class="ui-command-trigger chrome press hit-area" data-ui-command-open aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K">
            <x-ui.icon name="magnifying-glass" size="md" />
            <span class="ui-command-trigger-label">{{ __('ds_overlays.command_trigger') }}</span>
            <x-ui.kbd class="ui-command-trigger-keys" aria-hidden="true" :keys="[['label' => __('ds_overlays.key_ctrl'), 'attributes' => ['data-ui-command-mod' => true]], 'K']" />
        </a>
    @endif

    <dialog id="{{ $id }}" class="ui-dialog ui-command" data-dismissible="true" aria-label="{{ __('ds_overlays.command_title') }}" x-data="uiDialog">
        <div class="ui-dialog-panel ui-command-panel">
            <form method="get" action="{{ $safeAction }}" role="search" class="ui-command-form">
                <x-ui.icon name="magnifying-glass" size="md" class="ui-command-form-icon" />
                <input
                    type="search"
                    name="{{ $name }}"
                    class="ui-command-input"
                    role="combobox"
                    aria-expanded="false"
                    aria-controls="{{ $listId }}"
                    aria-autocomplete="list"
                    aria-label="{{ __('ds_overlays.command_title') }}"
                    placeholder="{{ __('ds_overlays.command_placeholder') }}"
                    autocomplete="off"
                    autocapitalize="off"
                    spellcheck="false"
                    enterkeyhint="search"
                    maxlength="120"
                    autofocus
                >
                {{-- type="button": formun varsayılan (Enter ile tetiklenen) düğmesi OLMAMALI; Enter aramayı gönderir, bu düğme yalnız kapatır. --}}
                <button type="button" commandfor="{{ $id }}" command="close" class="ui-command-esc chrome hit-area" aria-label="{{ __('ds_overlays.command_close_button') }}" aria-keyshortcuts="Escape">
                    <x-ui.kbd>{{ __('ds_overlays.key_esc') }}</x-ui.kbd>
                </button>
            </form>

            <div class="ui-command-body">
                <p id="{{ $statusId }}" class="ui-command-status" role="status" aria-live="polite" data-ui-command-status></p>
                <div id="{{ $listId }}" role="listbox" aria-label="{{ __('ds_overlays.command_results_label') }}">{{ $slot }}</div>
            </div>

            <div class="ui-command-footer" aria-hidden="true">
                <span class="ui-command-hint"><x-ui.kbd><x-ui.icon name="arrow-up" size="sm" /></x-ui.kbd><x-ui.kbd><x-ui.icon name="arrow-down" size="sm" /></x-ui.kbd>{{ __('ds_overlays.command_hint_navigate') }}</span>
                <span class="ui-command-hint"><x-ui.kbd><x-ui.icon name="arrow-turn-down-left" size="sm" /></x-ui.kbd>{{ __('ds_overlays.command_hint_open') }}</span>
                <span class="ui-command-hint"><x-ui.kbd>{{ __('ds_overlays.key_esc') }}</x-ui.kbd>{{ __('ds_overlays.command_hint_close') }}</span>
            </div>
        </div>
    </dialog>
</div>
