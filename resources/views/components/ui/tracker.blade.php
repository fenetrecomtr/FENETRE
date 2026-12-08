{{--
    Gün izleyici: art arda dizilen günlerin (ör. 90 günlük hizmet durumu) eşit genişlikli çubukları. Sığmazsa küçülür, kaydırma yoktur.
    Erişilebilirlik yalnız `title` ya da renge bağlı değildir: kapsayıcının adı ve metin özeti vardır, her gün ekran okuyucuya okunan
    bir metin taşır, liste Tab ile odaklanır ve `uiTracker` ile ok/Home/End tuşları günleri gezip görünür satırda ve canlı bölgede yazar.
    İşaretçi (fare, parmak) şerit üzerinde gezdirilince aynı satıra yazar; dokunmada okuma parmak kalkınca silinmez. JS yokken tüm günler
    ekran okuyucuda okunur (`title` yoktur: sr-only metinle çift okunurdu).
    Renk tek ipucu değildir: "kısmi kesinti" çizgili, "veri yok" çizgili-sönük desenlidir; `legend` renk/desen anlamlarını görünür yazar.

    Props:  label    İzleyicinin adı (zorunlu; ör. "Son 90 günün günlük durumu")
            days     Günler, eskiden yeniye: [['state' => operational|degraded|partial-outage|major-outage|maintenance|no-data, 'label' => 'gün: durum']]
            summary  Tüm dönemin tek cümlelik metin özeti (ör. "Son 90 günde kesinti kaydedilmedi.")
            start    Sol uç etiketi (ör. "90 gün önce")
            end      Sağ uç etiketi (ör. "Bugün")
            legend   true ise listede bulunan durumların renk/desen açıklaması görünür yazılır
--}}
@use('App\Support\DesignSystem\ComponentVariants')

@props([
    'label',
    'days' => [],
    'summary' => null,
    'start' => null,
    'end' => null,
    'legend' => false,
])

@php
    $states = ['no-data', 'operational', 'degraded', 'partial-outage', 'major-outage', 'maintenance'];
    $resolved = array_map(fn (array $day): string => ComponentVariants::pick('x-ui.tracker', 'state', $day['state'] ?? null, $states, 'no-data'), array_values($days));
    $present = array_values(array_intersect($states, array_unique($resolved)));
    // Özet paragrafı listenin açıklaması olur: ekran okuyucu 90 günü tek tek gezmeden önce sonucu duyar.
    $summaryId = filled($summary) ? 'tracker-summary-'.substr(md5($label.$summary), 0, 8) : null;
@endphp

<div {{ $attributes->merge(['class' => 'ui-tracker', 'x-data' => 'uiTracker']) }}>
    @if (filled($summary))
        <p class="ui-sr-only" id="{{ $summaryId }}">{{ $summary }}</p>
    @endif

    <ol class="ui-tracker-list" tabindex="0" aria-label="{{ $label }}. {{ __('ds_data.tracker_hint') }}" @if ($summaryId) aria-describedby="{{ $summaryId }}" @endif x-ref="list" x-on:keydown="navigate" x-on:pointermove="point" x-on:pointerdown="point" x-on:blur="clear" x-on:pointerleave="leave" x-on:click.outside="clear">
        @foreach (array_values($days) as $position => $day)
            <li class="ui-tracker-day" data-state="{{ $resolved[$position] }}"><span class="ui-sr-only">{{ $day['label'] }}</span></li>
        @endforeach
    </ol>

    @if (filled($start) || filled($end))
        <p class="ui-tracker-axis" aria-hidden="true">
            <span>{{ $start }}</span>
            <span>{{ $end }}</span>
        </p>
    @endif

    @if ($legend && $present !== [])
        <ul class="ui-tracker-legend" aria-label="{{ __('ds_data.tracker_legend') }}">
            @foreach ($present as $state)
                <li><span class="ui-tracker-swatch" data-state="{{ $state }}" aria-hidden="true"></span>{{ __('ds_data.tracker_state.'.$state) }}</li>
            @endforeach
        </ul>
    @endif

    {{-- Etkin günün görünür okuması; klavye kullanıcısı için canlı bölge. --}}
    <p class="ui-tracker-readout" role="status" x-ref="readout"></p>
</div>
