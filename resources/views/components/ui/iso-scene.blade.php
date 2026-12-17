{{--
    İzometrik akış çizimi: ortada etiketli çekirdek blok, çevresinde en çok üç düğüm; çekirdekten düğümlere sırayla paket akar,
    her düğümün kısa alt yazısı kendi diliminde görünür. Koddan çizilen özgün kompozisyondur (görsel dosyası yok) ve renkleri
    yalnız token'lardan alır. Çizim süstür (`aria-hidden`): anlam sayfa metnindedir; alt yazılar yalnız çizimin içindeki
    görsel özettir. Hareket azaltma istenince akış durur, ilk düğümün alt yazısı sabit görünür.
    Kapsayıcıyı doldurur (`width/height: 100%`); `x-ui.page-header` `media` slotunda kullanılır.

    Kullanım:  <x-ui.iso-scene core="Core" :nodes="[['label' => 'Backups', 'caption' => 'Daily backup, kept four weeks']]" />
    Props:     layout hub (varsayılan: ortada çekirdek, çevresinde düğümler; bir şeyin merkezden dağılışı) | flow (bir sürecin akışı: karolar V biçiminde dizilir,
                      her karonun üstünde `icon` simgesi durur, paket karodan karoya geçer, son karo koyu varış noktasıdır; çekirdek yoktur)
                      | dialog (soru ve cevap: iki izometrik duvar düzleminde V biçiminde birleşen balonlar; solda soru yazılır, sağda önce "yazıyor" noktaları,
                      sonra cevap çubukları dolar, onay işareti çıkar ve cevap metni (alt yazı) görünür; çekirdek yoktur)
                      | skyline (üretilen işler: her dilimde bir kule zeminden yükselir, tepesine bayrak dikilir, alt yazı projenin türünü söyler)
                      | steps (büyüme: yükselen bloklar, top basamaktan basamağa çıkar, son blokta bayrak; çekirdek yoktur)
                      | letter (ulaşma: solda zarf, sağda konum işareti; zarftan sayfa yay çizerek uçar, varışta halka yayılır. İlk iki düğümün etiketi zarfın ve
                      konumun etiketidir, üç alt yazı sırayla görünür)
                      | wall (referanslar: 3x3 karo duvarı; her dilimde bir sıra karo yükselir, ortadaki karo koyudur; etiket sıranın adı, alt yazı sahnenin üstünde görünür)
                      | press (yazılar: solda kapaklı yazı sayfası, sağda koyu dizin panosu; her dilimde panonun sıradaki satırı yanar, sayfanın başlığı
                      o yazının etiketine döner ve metin satırları dolar; çekirdek yoktur)
               core   Çekirdek bloğun etiketi (en çok 9 karakter; yalnız hub)
               nodes  Düğümler (en çok 3): [label (zorunlu, en çok 14 karakter; dialog'da soru balonuna sığan en çok 24), caption (en çok 48 karakter; dialog'da cevap),
                      icon (flow karosu simgesi: mail | chat | calendar | phone | pin | clock | check)]; etiketsiz düğüm atılır
--}}
@use('App\Support\DesignSystem\IsoScene')

@use('App\Support\DesignSystem\DataVariants')

@props([
    'layout' => 'hub',
    'core' => '',
    'nodes' => [],
])

@php
    $layout = DataVariants::option('iso-scene.layout', $layout);
    $isSteps = $layout === 'flow';
    // Konuya özel düzenler: işaretlemesi `iso-scene/{düzen}.blade.php` dosyasındadır.
    $isThemed = in_array($layout, ['dialog', 'skyline', 'steps', 'letter', 'wall', 'press'], true);
    $cleanNodes = IsoScene::nodes($nodes, in_array($layout, ['dialog', 'press'], true) ? IsoScene::DIALOG_LABEL_LIMIT : IsoScene::NODE_LABEL_LIMIT);
    $coreLabel = IsoScene::coreLabel((string) $core);
    $scene = IsoScene::core();

    if ($isThemed) {
        $themed = match ($layout) {
            'dialog' => IsoScene::dialog($cleanNodes),
            'skyline' => IsoScene::skyline($cleanNodes),
            'steps' => IsoScene::steps($cleanNodes),
            'letter' => IsoScene::letter($cleanNodes),
            'wall' => IsoScene::wall($cleanNodes),
            'press' => IsoScene::press($cleanNodes),
        };
        $placed = match ($layout) {
            'dialog', 'press' => $themed['items'] ?? [],
            'letter' => $themed['trips'] ?? [],
            'wall' => $themed['slides'] ?? [],
            default => $themed,
        };
        $height = match ($layout) {
            'dialog' => IsoScene::DIALOG_HEIGHT,
            'skyline' => IsoScene::SKYLINE_HEIGHT,
            'steps' => IsoScene::STEPS_HEIGHT,
            'letter' => IsoScene::LETTER_HEIGHT,
            'wall' => IsoScene::WALL_HEIGHT,
            'press' => IsoScene::PRESS_HEIGHT,
        };
        $captionY = 24;
    } else {
        $placed = $isSteps ? IsoScene::flow($cleanNodes) : IsoScene::layout($cleanNodes);
        $height = $isSteps ? IsoScene::FLOW_HEIGHT : IsoScene::HUB_HEIGHT;
        $captionY = $isSteps ? 24 : 30;
    }

    $seconds = IsoScene::duration(count($placed));
    $first = $placed[0]['caption'] ?? '';
@endphp

@if ($isThemed)
<div {{ $attributes->class(['ui-iso-scene']) }} aria-hidden="true">
    <svg class="ui-iso-svg" viewBox="0 0 500 {{ $height }}" focusable="false">
        @include('components.ui.iso-scene.'.$layout, ['scene' => $themed, 'placed' => $placed, 'seconds' => $seconds, 'captionY' => $captionY])
    </svg>
</div>
@else

<div {{ $attributes->class(['ui-iso-scene']) }} aria-hidden="true">
    <svg class="ui-iso-svg" viewBox="0 0 500 {{ $height }}" focusable="false">
        {{-- Yollar: çekirdekten düğümlere (hub) ya da bloktan bloğa (steps) kesikli iz --}}
        @foreach ($placed as $node)
            @if ($node['path'] !== null)
                <path class="ui-iso-track" d="{{ $node['path'] }}" />
            @endif
        @endforeach

        {{-- Çekirdek: taban levha + etiketli blok (yalnız hub) --}}
        @unless ($isSteps)
        <g class="ui-iso-box">
            <polygon class="ui-iso-face" data-face="left" points="{{ $scene['base']['left'] }}" />
            <polygon class="ui-iso-face" data-face="right" points="{{ $scene['base']['right'] }}" />
            <polygon class="ui-iso-face" data-face="top" points="{{ $scene['base']['top'] }}" />
        </g>
        <g class="ui-iso-box" data-core="true">
            <polygon class="ui-iso-face" data-face="left" points="{{ $scene['block']['left'] }}" />
            <polygon class="ui-iso-face" data-face="right" points="{{ $scene['block']['right'] }}" />
            <polygon class="ui-iso-face" data-face="top" points="{{ $scene['block']['top'] }}" />
            @if ($coreLabel !== '')
                <g transform="{{ $scene['label']['matrix'] }}">
                    <text class="ui-iso-core-label" x="{{ $scene['label']['x'] }}" y="{{ $scene['label']['y'] }}" text-anchor="middle">{{ $coreLabel }}</text>
                </g>
            @endif
        </g>
        @endunless

        {{-- Düğümler --}}
        @foreach ($placed as $node)
            <g class="ui-iso-node">
                <g class="ui-iso-box" @if ($node['goal'] ?? false) data-core="true" @endif>
                    <polygon class="ui-iso-face" data-face="left" points="{{ $node['box']['left'] }}" />
                    <polygon class="ui-iso-face" data-face="right" points="{{ $node['box']['right'] }}" />
                    <polygon class="ui-iso-face" data-face="top" points="{{ $node['box']['top'] }}" />
                </g>
                @if ($node['icon_svg'] ?? null)
                    {{-- Karonun üst yüzüne yatırılmış simge (`IsoScene::ICONS`, betiksiz sabit işaretleme) --}}
                    <g class="ui-iso-icon" transform="{{ $node['icon_transform'] }}">{!! $node['icon_svg'] !!}</g>
                @endif
                {{-- Varış vurgusu: düğümün üst yüzü kendi diliminde yanar --}}
                <polygon class="ui-iso-glow" points="{{ $node['box']['top'] }}" opacity="0">
                    <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $node['timing']['node']['values'] }}" keyTimes="{{ $node['timing']['node']['times'] }}" />
                </polygon>
                <text class="ui-iso-node-label" x="{{ $node['label_x'] }}" y="{{ $node['label_y'] }}" text-anchor="middle">{{ $node['label'] }}</text>
            </g>
        @endforeach

        {{-- Hareket: paketler ve alt yazılar (hareket azaltmada gizlenir) --}}
        <g class="ui-iso-motion">
            @foreach ($placed as $node)
                @unless ($isSteps)
                    <polygon class="ui-iso-glow" points="{{ $scene['block']['top'] }}" opacity="0">
                        <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $node['timing']['crown']['values'] }}" keyTimes="{{ $node['timing']['crown']['times'] }}" />
                    </polygon>
                @endunless
                @if ($node['path'] !== null)
                    <circle class="ui-iso-packet" r="4" opacity="0">
                        <animateMotion dur="{{ $seconds }}s" repeatCount="indefinite" calcMode="linear" path="{{ $node['path'] }}" keyPoints="{{ $node['timing']['travel']['points'] }}" keyTimes="{{ $node['timing']['travel']['times'] }}" />
                        <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $node['timing']['packet']['values'] }}" keyTimes="{{ $node['timing']['packet']['times'] }}" />
                    </circle>
                @endif
                @if ($node['caption'] !== '')
                    <text class="ui-iso-caption" x="250" y="{{ $captionY }}" text-anchor="middle" opacity="0">{{ $node['caption'] }}
                        <animate attributeName="opacity" dur="{{ $seconds }}s" repeatCount="indefinite" values="{{ $node['timing']['caption']['values'] }}" keyTimes="{{ $node['timing']['caption']['times'] }}" />
                    </text>
                @endif
            @endforeach
        </g>

        {{-- Sabit durum: yalnız hareket azaltmada görünür --}}
        @if ($first !== '')
            <text class="ui-iso-caption ui-iso-still" x="250" y="{{ $captionY }}" text-anchor="middle">{{ $first }}</text>
        @endif
    </svg>
</div>
@endif
