{{-- `wall` düzeni: 3x3 karo duvarı; her dilimde bir sıra yükselir. Veri: $scene (`IsoScene::wall`), $placed (dilimler), $seconds, $captionY. --}}
{{-- Karolar arkadan öne çizilir; sabit işaretleme tam boydur (hareket azaltma), hareket açıkken yüzler zeminden yükselir --}}
@foreach ($scene['tiles'] as $tile)
    <g class="ui-iso-box" @if ($tile['goal']) data-core="true" @endif>
        @foreach ($tile['faces'] as $face)
            <polygon class="ui-iso-face" data-face="{{ $face['face'] }}" points="{{ $tile['final'][$face['face']] }}">
                <animate attributeName="points" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $face['values'] }}" keyTimes="{{ $face['times'] }}" />
            </polygon>
        @endforeach
    </g>
@endforeach

<g class="ui-iso-motion">
    @foreach ($placed as $slide)
        <text class="ui-iso-node-label" x="250" y="{{ $scene['label_y'] }}" text-anchor="middle" opacity="0">{{ $slide['label'] }}
            <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $slide['timing']['caption']['values'] }}" keyTimes="{{ $slide['timing']['caption']['times'] }}" />
        </text>
        @if ($slide['caption'] !== '')
            <text class="ui-iso-caption" x="250" y="{{ $captionY }}" text-anchor="middle" opacity="0">{{ $slide['caption'] }}
                <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $slide['timing']['caption']['values'] }}" keyTimes="{{ $slide['timing']['caption']['times'] }}" />
            </text>
        @endif
    @endforeach
</g>
@if ($placed !== [])
    <text class="ui-iso-node-label ui-iso-still" x="250" y="{{ $scene['label_y'] }}" text-anchor="middle">{{ $placed[0]['label'] }}</text>
    @if ($placed[0]['caption'] !== '')
        <text class="ui-iso-caption ui-iso-still" x="250" y="{{ $captionY }}" text-anchor="middle">{{ $placed[0]['caption'] }}</text>
    @endif
@endif
