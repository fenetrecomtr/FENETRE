{{--
    Kod bloğu: <pre><code>; yatay kaydırılır, klavye ile odaklanır. Sözdizimi renklendirmesi yoktur (JS'siz SSR, küçük CSS).
    Props:  code      kod metni (kaçışlanır); verilmezse slot içeriği basılır
            language  dil adı (başlıkta gösterilir; code öğesine `language-*` sınıfı verir)
            title     başlık/dosya adı (verilirse üst şeritte görünür)
            copy      true ise kopyala düğmesi eklenir; düğme yalnız JS varken görünür (başlık/dil yoksa şerit de JS'siz gizlidir)
            wrap      true ise uzun satırlar kaydırılmaz, sarılır
    Slot ile verilen kod, çağıran tarafından kaçışlanmış olmalıdır (@verbatim + {{ }} ya da e() ile).
--}}
@props([
    'code' => null,
    'language' => null,
    'title' => null,
    'copy' => true,
    'wrap' => false,
])

@php
    $language = $language ? preg_replace('/[^a-z0-9+#-]/i', '', $language) : null;
    $hasHead = filled($title) || filled($language) || $copy;
    $codeName = filled($title) ? $title : $language;
@endphp

<figure {{ $attributes->merge(['class' => 'ui-code', 'data-wrap' => $wrap ? 'true' : null, 'x-data' => $copy ? 'uiCopy' : null, 'data-label-copy' => __('ds.copy'), 'data-label-copied' => __('ds.copied'), 'data-label-failed' => __('ds_data.copy_failed')]) }}>
    @if ($hasHead)
        <figcaption class="ui-code-head">
            @if (filled($title) || filled($language))
                <span class="ui-code-title">{{ $codeName }}</span>
            @endif
            @if (filled($title) && filled($language))
                <span>{{ $language }}</span>
            @endif
            @if ($copy)
                <button type="button" class="ui-code-copy chrome hit-area press" hidden x-ref="button" x-on:click="copy" x-bind:data-copied="copied" x-bind:data-failed="failed">
                    <x-ui.icon name="document-duplicate" size="sm" class="ui-code-copy-idle" />
                    <x-ui.icon name="check" size="sm" class="ui-code-copy-done" />
                    <x-ui.icon name="exclamation-triangle" size="sm" class="ui-code-copy-failed" />
                    <span class="ui-sr-only" x-text="label">{{ __('ds.copy') }}</span>
                </button>
                {{-- Sonuç duyurusu düğmenin dışındaki kalıcı canlı bölgededir (düğme içindeki bölge bazı ekran okuyucularda okunmaz); bölge yalnız sonuç varken dolar, açılışta ve sıfırlamada boştur. --}}
                <span class="ui-sr-only" role="status" x-text="copied || failed ? label : ''"></span>
            @endif
        </figcaption>
    @endif
    <pre class="ui-code-pre" tabindex="0" role="region" aria-label="{{ __('ds_data.code_label') }}{{ filled($codeName) ? ': '.$codeName : '' }}"><code x-ref="code" @if ($language) class="language-{{ $language }}" @endif>{{ $code ?? $slot }}</code></pre>
</figure>
