{{--
    Fiyat tablosu: plan başına yatay satır (kimlik · dahil modüller · fiyat ve çağrı). Fiyat seçicisi başlıkla aynı satırda.
    Veri: $assets, $uid, $title, $intro, $footnote, $note, $plans (PlanOffer listesi), $showControls, $selection, $action.
--}}
{!! $assets !!}
<section class="ui-band" aria-labelledby="{{ $uid }}-title">
    <div class="ui-container ui-stack">
        <x-ui.section-head :id="$uid.'-title'" :title="$title" :description="$intro">
            @if ($showControls)
                <x-slot:action>
                    @include('site.catalog.partials.controls')
                </x-slot:action>
            @endif
        </x-ui.section-head>

        <x-ui.plan.group layout="row">
            @foreach ($plans as $plan)
                @include('site.catalog.partials.plan', ['layout' => 'row', 'limit' => null, 'anchor' => $plan->anchor])
            @endforeach
        </x-ui.plan.group>

        @include('site.catalog.partials.note', ['note' => $note, 'footnote' => $footnote])
    </div>
</section>
