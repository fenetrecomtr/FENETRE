{{--
    Yüklenemeyen liste: hata iletisi ve yeniden dene eylemi.
    Props: message (varsayılan genel ileti), href (yeniden dene bağlantısı; verilmezse `actions` slotu kullanılır)
--}}
@props(['message' => null, 'href' => null])

<div {{ $attributes->merge(['class' => 'ui-load-error', 'role' => 'alert']) }}>
    <x-ui.icon name="exclamation-triangle" />
    <p>{{ $message ?? __('ds_data.load_error') }}</p>
    @if (filled($href))
        <x-ui.button :href="$href" variant="outline" size="sm" icon="arrow-path">{{ __('ds_data.retry') }}</x-ui.button>
    @elseif (isset($actions))
        {{ $actions }}
    @endif
</div>
