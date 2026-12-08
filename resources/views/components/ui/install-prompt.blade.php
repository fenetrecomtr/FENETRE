{{--
    Uygulama kurulum istemi (PWA). Yalnızca iyileştirmedir: JS yoksa ya da kurulum mümkün değilse hiçbir şey görünmez.
      - Chromium: `beforeinstallprompt` yakalanır; kart görünür, "Yükle" sistem istemini açar.
      - iOS/iPadOS ve macOS Safari: programatik istem yoktur; kart "Yükle"de adım adım rehber penceresini (<dialog>) açar.
      - Yüklü uygulamada (standalone) hiçbir şey görünmez. Kart kapatılınca 14 gün çıkmaz.
    Sayfadaki herhangi bir düğme `data-install-trigger` taşırsa (ve `hidden` ise) kurulum mümkün olunca görünür ve aynı akışı başlatır.

    Props: name   uygulamanın görünen adı (dışarıdan gelir; kartta başlığın altına yazılır, boşsa yazılmaz)
           icon   uygulama ikonunun adresi (isteğe bağlı; marka dosyası dışarıdan gelir)
    Kart ve rehber penceresi ayrı öğelerdir. Başlık/açıklama/adımlar lang/*/ds_navigation.php (install.*) dosyasındandır.
--}}
@props([
    'name' => null,
    'icon' => null,
])

<div {{ $attributes->merge(['class' => 'ui-install-root']) }} x-data="installPrompt">
    <div class="ui-install" role="region" aria-label="{{ __('ds_navigation.install.title') }}" data-install-card hidden>
        @if (filled($icon))
            <img class="ui-install-icon" src="{{ $icon }}" alt="" width="40" height="40" decoding="async">
        @else
            <span class="ui-install-icon" data-fallback aria-hidden="true"><x-ui.icon name="arrow-down-tray" size="lg" /></span>
        @endif

        <div class="ui-install-body">
            <p class="ui-install-title">{{ __('ds_navigation.install.title') }}</p>
            <p class="ui-install-text">
                @if (filled($name))
                    <span class="ui-install-name">{{ $name }}</span>
                @endif
                {{ __('ds_navigation.install.description') }}
            </p>
        </div>

        <div class="ui-install-actions">
            <x-ui.button size="sm" data-install-action>{{ __('ds_navigation.install.action') }}</x-ui.button>
            <x-ui.button variant="ghost" size="icon-sm" icon="x-mark" :label="__('ds_navigation.install.dismiss')" data-install-dismiss />
        </div>
    </div>

    {{-- Rehber penceresi kartın dışındadır: kart gizliyken de (başka bir kurulum düğmesinden) açılabilsin. Ortak dialog bileşenidir. --}}
    <x-ui.dialog id="ui-install-guide" size="sm" :title="__('ds_navigation.install.guide_title')" data-install-guide>
        <ol class="ui-install-steps" data-guide="ios" hidden>
            @foreach (trans('ds_navigation.install.ios_steps') as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>
        <ol class="ui-install-steps" data-guide="mac" hidden>
            @foreach (trans('ds_navigation.install.mac_steps') as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>

        <x-slot:footer>
            <form method="dialog">
                <x-ui.button type="submit" size="sm">{{ __('ds.close') }}</x-ui.button>
            </form>
        </x-slot:footer>
    </x-ui.dialog>
</div>
