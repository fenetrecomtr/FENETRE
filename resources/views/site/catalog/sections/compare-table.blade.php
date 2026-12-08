{{--
    Karşılaştırma matrisi: tasarım sisteminin `pricing-compare` bölümü; plan sütunları fiyat ve çağrıyla gelir.
    Veri: $assets, $uid, $title, $intro, $note, $columns (bileşen plan sütunları), $groups, $showControls, $selection, $action.
--}}
{!! $assets !!}
@if ($showControls)
    <div class="ui-pricing-compare-toolbar">
        <div class="ui-container site-compare-controls">
            <div class="site-compare-form">
                @include('site.catalog.partials.controls')
            </div>
        </div>
    </div>
@endif

<x-ui.section.pricing-compare :id="$uid" :title="$title" :description="$intro" :plans="$columns" :groups="$groups" :note="$note" />
