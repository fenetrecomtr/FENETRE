{{-- `skyline` düzeni: zeminden yükselen kuleler ve tepelerinde bayrak. Veri: $scene (`IsoScene::skyline`), $placed, $seconds, $captionY. --}}
{{-- Zemin levhaları --}}
@foreach ($placed as $tower)
    <g class="ui-iso-box">
        <polygon class="ui-iso-face" data-face="left" points="{{ $tower['base']['left'] }}" />
        <polygon class="ui-iso-face" data-face="right" points="{{ $tower['base']['right'] }}" />
        <polygon class="ui-iso-face" data-face="top" points="{{ $tower['base']['top'] }}" />
    </g>
@endforeach

{{-- Kuleler: sabit işaretleme tam boydur (hareket azaltma); hareket açıkken yüzler zeminden yükselir --}}
@foreach ($placed as $tower)
    <g class="ui-iso-box">
        @foreach ($tower['faces'] as $face)
            <polygon class="ui-iso-face" data-face="{{ $face['face'] }}" points="{{ $tower['tower'][$face['face']] }}">
                <animate attributeName="points" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $face['values'] }}" keyTimes="{{ $face['times'] }}" />
            </polygon>
        @endforeach
    </g>
    <text class="ui-iso-node-label" x="{{ $tower['label_x'] }}" y="{{ $tower['label_y'] }}" text-anchor="middle">{{ $tower['label'] }}</text>
@endforeach

{{-- Bayraklar: kulenin tepesiyle birlikte yükselir --}}
@foreach ($placed as $tower)
    <g transform="translate({{ $tower['flag']['x'] }} {{ $tower['flag']['y'] }})">
        <animateTransform attributeName="transform" type="translate" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $tower['flag']['x'] }} {{ $tower['flag']['y'] + $tower['flag']['rise'] }};{{ $tower['flag']['x'] }} {{ $tower['flag']['y'] + $tower['flag']['rise'] }};{{ $tower['flag']['x'] }} {{ $tower['flag']['y'] }};{{ $tower['flag']['x'] }} {{ $tower['flag']['y'] }};{{ $tower['flag']['x'] }} {{ $tower['flag']['y'] + $tower['flag']['rise'] }};{{ $tower['flag']['x'] }} {{ $tower['flag']['y'] + $tower['flag']['rise'] }}" keyTimes="{{ $tower['flag']['times'] }}" />
        <line class="ui-iso-pole" x1="0" y1="0" x2="0" y2="-26" />
        <polygon class="ui-iso-pennant" points="0,-26 16,-20 0,-14" />
    </g>
@endforeach

{{-- Alt yazılar --}}
<g class="ui-iso-motion">
    @foreach ($placed as $tower)
        @if ($tower['caption'] !== '')
            <text class="ui-iso-caption" x="250" y="{{ $captionY }}" text-anchor="middle" opacity="0">{{ $tower['caption'] }}
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $tower['timing']['caption']['values'] }}" keyTimes="{{ $tower['timing']['caption']['times'] }}" />
            </text>
        @endif
    @endforeach
</g>
@if (($placed[0]['caption'] ?? '') !== '')
    <text class="ui-iso-caption ui-iso-still" x="250" y="{{ $captionY }}" text-anchor="middle">{{ $placed[0]['caption'] }}</text>
@endif
