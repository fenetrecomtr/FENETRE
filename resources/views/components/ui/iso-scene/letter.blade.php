{{-- `letter` düzeni: solda zarf, sağda konum işareti; zarftan sayfa uçar. Veri: $scene (`IsoScene::letter`), $placed, $seconds, $captionY. --}}
@php
    $tile = $scene['tile'];
    $envelope = $scene['envelope'];
@endphp

<path class="ui-iso-track" d="{{ $scene['path'] }}" />

{{-- Zarf --}}
<g class="ui-iso-box">
    <polygon class="ui-iso-face" data-face="left" points="{{ $envelope['left'] }}" />
    <polygon class="ui-iso-face" data-face="right" points="{{ $envelope['right'] }}" />
    <polygon class="ui-iso-face" data-face="top" points="{{ $envelope['top'] }}" />
</g>
<polyline class="ui-iso-fold" points="{{ $scene['flap'] }}" />
<text class="ui-iso-node-label" x="{{ $scene['from_x'] }}" y="{{ $scene['envelope_label_y'] }}" text-anchor="middle">{{ $placed[0]['label'] ?? '' }}</text>

{{-- Konum karosu ve iğne --}}
<g class="ui-iso-box" data-core="true">
    <polygon class="ui-iso-face" data-face="left" points="{{ $tile['left'] }}" />
    <polygon class="ui-iso-face" data-face="right" points="{{ $tile['right'] }}" />
    <polygon class="ui-iso-face" data-face="top" points="{{ $tile['top'] }}" />
</g>
<path class="ui-iso-pin" transform="translate({{ $scene['pin']['x'] }} {{ $scene['pin']['y'] }})" d="M0 0 L-9 -16 A10 10 0 1 1 9 -16 Z" />
<text class="ui-iso-node-label" x="{{ $scene['to_x'] }}" y="{{ $envelope['y'] + $tile['depth'] + $tile['height'] + 16 }}" text-anchor="middle">{{ $placed[1]['label'] ?? '' }}</text>

<g class="ui-iso-motion">
    @foreach ($placed as $trip)
        <ellipse class="ui-iso-glow" cx="{{ $scene['ripple_at'][0] }}" cy="{{ $scene['ripple_at'][1] }}" rx="10" ry="6" opacity="0">
            <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $trip['ripple']['opacity'] }}" keyTimes="{{ $trip['ripple']['times'] }}" />
            <animate attributeName="rx" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $trip['ripple']['rx'] }}" keyTimes="{{ $trip['ripple']['times'] }}" />
            <animate attributeName="ry" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $trip['ripple']['ry'] }}" keyTimes="{{ $trip['ripple']['times'] }}" />
        </ellipse>
        <polygon class="ui-iso-sheet" points="-8,-6 8,-6 8,6 -8,6" opacity="0">
            <animateMotion dur="{{ $seconds }}s" repeatCount="indefinite" calcMode="linear" path="{{ $scene['path'] }}" keyPoints="{{ $trip['timing']['travel']['points'] }}" keyTimes="{{ $trip['timing']['travel']['times'] }}" />
            <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $trip['timing']['packet']['values'] }}" keyTimes="{{ $trip['timing']['packet']['times'] }}" />
        </polygon>
        @if ($trip['caption'] !== '')
            <text class="ui-iso-caption" x="250" y="{{ $captionY }}" text-anchor="middle" opacity="0">{{ $trip['caption'] }}
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $trip['timing']['caption']['values'] }}" keyTimes="{{ $trip['timing']['caption']['times'] }}" />
            </text>
        @endif
    @endforeach
</g>
@if (($placed[0]['caption'] ?? '') !== '')
    <text class="ui-iso-caption ui-iso-still" x="250" y="{{ $captionY }}" text-anchor="middle">{{ $placed[0]['caption'] }}</text>
@endif
