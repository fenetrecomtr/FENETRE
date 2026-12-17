{{-- `press` düzeni: yazı sayfası (sol düzlem) ve dizin panosu (sağ düzlem). Veri: $scene (`IsoScene::press`), $placed, $seconds, $captionY. --}}
@php
    $w = $scene['width'];
    $h = $scene['height'];
    $text = $scene['text_width'];
    $first = $placed[0] ?? null;
@endphp

{{-- Yazı sayfası: kalınlık için alta kaydırılmış kopya, sayfa; üstte başlık ve metin satırları, altta kapak (yükselen çubuklar) --}}
<g transform="translate(0 7)"><g transform="{{ $scene['sheet_plane'] }}">
    <rect class="ui-iso-bubble" data-role="depth" x="0" y="0" width="{{ $w }}" height="{{ $h }}" rx="10" />
</g></g>
<g transform="{{ $scene['sheet_plane'] }}">
    <rect class="ui-iso-bubble" data-role="question" x="0" y="0" width="{{ $w }}" height="{{ $h }}" rx="10" />
    <rect class="ui-iso-paper-cover" x="14" y="58" width="{{ $text }}" height="46" rx="6" />
    @foreach ([[70, 10], [86, 16], [102, 22], [118, 30]] as [$barX, $barHeight])
        <rect class="ui-iso-paper-mark" x="{{ $barX }}" y="{{ 96 - $barHeight }}" width="9" height="{{ $barHeight }}" rx="2" />
    @endforeach
    {{-- Hareket azaltmada: ilk başlık ve dolu metin satırları --}}
    @if ($first)
        <text class="ui-iso-question-text ui-iso-paper-title ui-iso-still" x="14" y="30">{{ $first['label'] }}</text>
    @endif
    <rect class="ui-iso-paper-line ui-iso-still" x="14" y="38" width="{{ $text }}" height="5" rx="2.5" />
    <rect class="ui-iso-paper-line ui-iso-still" x="14" y="47" width="{{ round($text * 0.7, 1) }}" height="5" rx="2.5" />
</g>

{{-- Dizin panosu: koyu yüzey; her satırda küçük kapak ve iki metin çubuğu --}}
<g transform="translate(0 7)"><g transform="{{ $scene['board_plane'] }}">
    <rect class="ui-iso-bubble" data-role="depth" x="0" y="0" width="{{ $w }}" height="{{ $h }}" rx="10" />
</g></g>
<g transform="{{ $scene['board_plane'] }}">
    <rect class="ui-iso-bubble" data-role="answer" x="0" y="0" width="{{ $w }}" height="{{ $h }}" rx="10" />
    @foreach ($scene['rows'] as $rowY)
        <rect class="ui-iso-bubble-ink" x="16" y="{{ $rowY - 1 }}" width="28" height="22" rx="4" opacity="0.3" />
        <rect class="ui-iso-bubble-ink" x="54" y="{{ $rowY + 3 }}" width="112" height="6" rx="3" opacity="0.85" />
        <rect class="ui-iso-bubble-ink" x="54" y="{{ $rowY + 13 }}" width="72" height="4" rx="2" opacity="0.45" />
    @endforeach
    {{-- Hareket azaltmada: ilk satır seçili --}}
    <g class="ui-iso-still">
        <rect class="ui-iso-board-glow" x="8" y="{{ $scene['rows'][0] - 5 }}" width="{{ $w - 16 }}" height="30" rx="6" />
        <polyline class="ui-iso-bubble-line" points="176,{{ $scene['rows'][0] + 5 }} 181,{{ $scene['rows'][0] + 10 }} 176,{{ $scene['rows'][0] + 15 }}" />
    </g>
</g>

{{-- Hareket (hareket azaltmada gizlenir): seçili pano satırı, sayfa başlığı, dolan metin satırları, alt yazı --}}
<g class="ui-iso-motion">
    <g transform="{{ $scene['board_plane'] }}">
        @foreach ($placed as $index => $item)
            @isset($scene['rows'][$index])
                @php($rowY = $scene['rows'][$index])
                <g opacity="0">
                    <rect class="ui-iso-board-glow" x="8" y="{{ $rowY - 5 }}" width="{{ $w - 16 }}" height="30" rx="6" />
                    <polyline class="ui-iso-bubble-line" points="176,{{ $rowY + 5 }} 181,{{ $rowY + 10 }} 176,{{ $rowY + 15 }}" />
                    <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $item['timing']['caption']['values'] }}" keyTimes="{{ $item['timing']['caption']['times'] }}" />
                </g>
            @endisset
        @endforeach
    </g>
    <g transform="{{ $scene['sheet_plane'] }}">
        @foreach ($placed as $item)
            <text class="ui-iso-question-text ui-iso-paper-title" x="14" y="30" opacity="0">{{ $item['label'] }}
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $item['timing']['caption']['values'] }}" keyTimes="{{ $item['timing']['caption']['times'] }}" />
            </text>
        @endforeach
        <rect class="ui-iso-paper-line" x="14" y="38" width="0" height="5" rx="2.5">
            <animate attributeName="width" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $scene['line_first']['values'] }}" keyTimes="{{ $scene['line_first']['times'] }}" />
        </rect>
        <rect class="ui-iso-paper-line" x="14" y="47" width="0" height="5" rx="2.5">
            <animate attributeName="width" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $scene['line_second']['values'] }}" keyTimes="{{ $scene['line_second']['times'] }}" />
        </rect>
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
