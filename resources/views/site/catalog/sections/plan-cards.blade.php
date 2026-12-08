{{--
    Plan kartları: dikey kartlar, kart başına ad, fiyat, kısa dahil modül listesi ve tek çağrı düğmesi.
    Veri: $assets, $uid, $title, $intro, $plans (PlanOffer listesi), $visibleModules, $note.
--}}
{!! $assets !!}
<section class="ui-band" aria-labelledby="{{ $uid }}-title">
    <div class="ui-container ui-stack">
        <x-ui.section-head :id="$uid.'-title'" :title="$title" :description="$intro" />

        <x-ui.plan.group layout="card">
            @foreach ($plans as $plan)
                @include('site.catalog.partials.plan', ['layout' => 'card', 'limit' => $visibleModules])
            @endforeach
        </x-ui.plan.group>

        @include('site.catalog.partials.note', ['note' => $note])
    </div>
</section>
