{{-- `dialog` düzeni: soru balonu (sol düzlem) ve cevap balonu (sağ düzlem). Veri: $scene (`IsoScene::dialog`), $placed, $seconds, $captionY. --}}
@php
    $w = $scene['width'];
    $barW = $scene['bar_width'];
    $first = $placed[0] ?? null;
@endphp

{{-- Soru balonu (sol düzlem): kalınlık için alta kaydırılmış kopya, balon, kuyruk, "?" rozeti --}}
<g transform="translate(0 7)"><g transform="{{ $scene['question_plane'] }}">
    <rect class="ui-iso-bubble" data-role="depth" x="0" y="0" width="{{ $w }}" height="72" rx="12" />
    <polygon class="ui-iso-bubble" data-role="depth" points="168,72 196,72 204,94" />
</g></g>
<g transform="{{ $scene['question_plane'] }}">
    <rect class="ui-iso-bubble" data-role="question" x="0" y="0" width="{{ $w }}" height="72" rx="12" />
    <polygon class="ui-iso-bubble" data-role="question" points="168,72 196,72 204,94" />
    <circle class="ui-iso-badge" cx="26" cy="36" r="13" />
    <text class="ui-iso-question-mark" x="26" y="41" text-anchor="middle">?</text>
    @if ($first)
        <text class="ui-iso-question-text ui-iso-still" x="50" y="40">{{ $first['label'] }}</text>
    @endif
</g>

{{-- Cevap balonu (sağ düzlem): koyu yüzey; yazıyor noktaları, cevap çubukları, onay --}}
<g transform="translate(0 7)"><g transform="{{ $scene['answer_plane'] }}">
    <rect class="ui-iso-bubble" data-role="depth" x="0" y="0" width="{{ $w }}" height="72" rx="12" />
    <polygon class="ui-iso-bubble" data-role="depth" points="42,72 14,72 6,94" />
</g></g>
<g transform="{{ $scene['answer_plane'] }}">
    <rect class="ui-iso-bubble" data-role="answer" x="0" y="0" width="{{ $w }}" height="72" rx="12" />
    <polygon class="ui-iso-bubble" data-role="answer" points="42,72 14,72 6,94" />
    {{-- Hareket azaltmada: dolu cevap çubukları --}}
    <rect class="ui-iso-bubble-ink ui-iso-still" x="24" y="22" width="{{ $barW }}" height="8" rx="4" />
    <rect class="ui-iso-bubble-ink ui-iso-still" x="24" y="42" width="{{ round($barW * 0.66, 1) }}" height="8" rx="4" />
</g>

{{-- Hareket (hareket azaltmada gizlenir): sorular, yazıyor noktaları, çubuklar, onay, cevap metni --}}
<g class="ui-iso-motion">
    <g transform="{{ $scene['question_plane'] }}">
        @foreach ($placed as $item)
            <text class="ui-iso-question-text" x="50" y="40" opacity="0">{{ $item['label'] }}
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $item['timing']['caption']['values'] }}" keyTimes="{{ $item['timing']['caption']['times'] }}" />
            </text>
        @endforeach
    </g>
    <g transform="{{ $scene['answer_plane'] }}">
        <g opacity="0">
            @foreach ([30, 44, 58] as $dotX)
                <circle class="ui-iso-bubble-ink" cx="{{ $dotX }}" cy="36" r="4" />
            @endforeach
            <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $scene['dots']['values'] }}" keyTimes="{{ $scene['dots']['times'] }}" />
        </g>
        <rect class="ui-iso-bubble-ink" x="24" y="22" width="0" height="8" rx="4">
            <animate attributeName="width" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $scene['bar_first']['values'] }}" keyTimes="{{ $scene['bar_first']['times'] }}" />
        </rect>
        <rect class="ui-iso-bubble-ink" x="24" y="42" width="0" height="8" rx="4">
            <animate attributeName="width" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $scene['bar_second']['values'] }}" keyTimes="{{ $scene['bar_second']['times'] }}" />
        </rect>
        <g opacity="0">
            <circle class="ui-iso-bubble-line" cx="{{ $w - 24 }}" cy="36" r="11" />
            <polyline class="ui-iso-bubble-line" points="{{ $w - 30 }},36 {{ $w - 25 }},41 {{ $w - 17 }},31" />
            <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $scene['check']['values'] }}" keyTimes="{{ $scene['check']['times'] }}" />
        </g>
    </g>
    @foreach ($placed as $item)
        @if ($item['caption'] !== '')
            <text class="ui-iso-caption" x="250" y="{{ $captionY }}" text-anchor="middle" opacity="0">{{ $item['caption'] }}
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $item['timing']['caption']['values'] }}" keyTimes="{{ $item['timing']['caption']['times'] }}" />
            </text>
        @endif
    @endforeach
</g>

@if ($first && $first['caption'] !== '')
    <text class="ui-iso-caption ui-iso-still" x="250" y="{{ $captionY }}" text-anchor="middle">{{ $first['caption'] }}</text>
@endif
