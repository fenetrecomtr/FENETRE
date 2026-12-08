{{--
    Yazışma iletisi: yazar, zaman, düz metin gövde (satır sonları korunur) ve ekler. Taraf yalnız renkle anlatılmaz: işaret ikonu
    vardır ve ekran okuyucu yazar adından sonra tarafı ("Siz" / "Ekip") okur.
    `time` çağıran tarafından yerel biçimlenir (`datetime` makine okunur karşılığıdır; verilmesi önerilir).
    Props: author  yazar adı (zorunlu); side own (varsayılan; iletiyi okuyan taraf) | team (karşı taraf: ekip);
           time  görünen zaman; datetime  ISO 8601; body  düz metin (kaçışlanır);
           redacted  ileti kaldırılmışsa true: gövde yerine `redactedText` (verilmezse genel "ileti kaldırıldı" metni) yazılır
    Slotlar: varsayılan slot gövdeden sonra ek içerik; attachments  `x-ui.attachment` öğeleri.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'author',
    'side' => 'own',
    'time' => null,
    'datetime' => null,
    'body' => null,
    'redacted' => false,
    'redactedText' => null,
])

@php
    $side = PrimitiveVariants::option('message-thread.item.side', $side);
@endphp

<li {{ $attributes->merge(['class' => 'ui-thread-item', 'data-side' => $side]) }}>
    <span class="ui-thread-marker" aria-hidden="true">
        <x-ui.icon :name="$side === 'team' ? 'lifebuoy' : 'user'" size="sm" />
    </span>
    <article class="ui-thread-message">
        <p class="ui-thread-head">
            <span class="ui-thread-author">{{ $author }}</span><span class="ui-sr-only">, {{ __('ds_data.thread_side.'.$side) }}</span>
            @if (filled($time))
                <time class="ui-thread-time" @if (filled($datetime)) datetime="{{ $datetime }}" @endif>{{ $time }}</time>
            @endif
        </p>
        @if ($redacted)
            <p class="ui-thread-redacted">{{ $redactedText ?? __('ds_data.thread_redacted') }}</p>
        @else
            @if (filled($body))
                <div class="ui-thread-body">{{ $body }}</div>
            @endif
            {{ $slot }}
            @isset($attachments)
                <ul class="ui-attachments" aria-label="{{ __('ds_primitives.attachments') }}">{{ $attachments }}</ul>
            @endisset
        @endif
    </article>
</li>
