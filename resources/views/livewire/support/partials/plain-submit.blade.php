{{--
    Betiksiz gönderim yolu: CSRF jetonu, (varsa) form damgası ve gönder düğmesi yalnız `noscript` içindedir; betik açıkken DOM'a
    hiç girmez, tek gönderim yolu Livewire'dır. Yalnız ilk çizimde basılır. Veri: $label, $stamp (isteğe bağlı), $variant, $icon.
--}}
<noscript>
    @csrf
    @isset($stamp)
        <input type="hidden" name="_form" value="{{ $stamp }}">
    @endisset
    <div class="ui-actions">
        <x-ui.button type="submit" :variant="$variant ?? 'default'" :icon="$icon">{{ $label }}</x-ui.button>
    </div>
</noscript>
