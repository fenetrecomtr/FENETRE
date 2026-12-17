{{-- `steps` düzeni: yükselen bloklar, basamaktan basamağa çıkan top ve son blokta bayrak. Veri: $placed (`IsoScene::steps`), $seconds, $captionY. --}}
@foreach ($placed as $step)
    @if ($step['path'] !== null)
        <path class="ui-iso-track" d="{{ $step['path'] }}" />
    @endif
@endforeach

@foreach ($placed as $step)
    <g class="ui-iso-node">
        <g class="ui-iso-box" @if ($step['goal']) data-core="true" @endif>
            <polygon class="ui-iso-face" data-face="left" points="{{ $step['box']['left'] }}" />
            <polygon class="ui-iso-face" data-face="right" points="{{ $step['box']['right'] }}" />
            <polygon class="ui-iso-face" data-face="top" points="{{ $step['box']['top'] }}" />
        </g>
        <polygon class="ui-iso-glow" points="{{ $step['box']['top'] }}" opacity="0">
            <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $step['timing']['node']['values'] }}" keyTimes="{{ $step['timing']['node']['times'] }}" />
        </polygon>
        @if ($step['goal'])
            <g transform="translate({{ $step['top'][0] }} {{ $step['top'][1] }})">
                <line class="ui-iso-pole" x1="0" y1="0" x2="0" y2="-26" />
                <polygon class="ui-iso-pennant" points="0,-26 16,-20 0,-14" />
            </g>
        @endif
        <text class="ui-iso-node-label" x="{{ $step['label_x'] }}" y="{{ $step['label_y'] }}" text-anchor="middle">{{ $step['label'] }}</text>
    </g>
@endforeach

<g class="ui-iso-motion">
    @foreach ($placed as $step)
        @if ($step['path'] !== null)
            <circle class="ui-iso-packet" r="5" opacity="0">
                <animateMotion dur="{{ $seconds }}s" repeatCount="indefinite" calcMode="linear" path="{{ $step['path'] }}" keyPoints="{{ $step['timing']['travel']['points'] }}" keyTimes="{{ $step['timing']['travel']['times'] }}" />
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $step['timing']['packet']['values'] }}" keyTimes="{{ $step['timing']['packet']['times'] }}" />
            </circle>
        @endif
        @if ($step['caption'] !== '')
            <text class="ui-iso-caption" x="250" y="{{ $captionY }}" text-anchor="middle" opacity="0">{{ $step['caption'] }}
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $step['timing']['caption']['values'] }}" keyTimes="{{ $step['timing']['caption']['times'] }}" />
            </text>
        @endif
    @endforeach
</g>
@if (($placed[0]['caption'] ?? '') !== '')
    <text class="ui-iso-caption ui-iso-still" x="250" y="{{ $captionY }}" text-anchor="middle">{{ $placed[0]['caption'] }}</text>
@endif
