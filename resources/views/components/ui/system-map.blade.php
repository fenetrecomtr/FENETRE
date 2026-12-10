{{--
    Sistem haritası: ortada merkez, çevresinde dört kenardan (üst, sol, sağ, alt) bağlanan düğümler. Her kenardaki düğümlerden merkeze (sağ düğümlerden
    sağdan sola) kesikli yollar uzanır ve yollar boyunca parçacıklar akar. Koddan çizilen özgün kompozisyondur (görsel dosyası
    yok) ve renkleri yalnız token'lardan alır.

    Çizim süstür (`aria-hidden`); anlam, aynı düğümleri kenar başlığıyla listeleyen metin listesindedir (yalnız ekran okuyucuya açık).
    Çizim her genişlikte aynı görünür; çok dar kapta alt yazılar gizlenir. Hareket azaltma istenince parçacıklar ve nabız durur,
    yollar ve düğümler sabit kalır.
    Kapsayıcının genişliğini doldurur; `x-ui.section.hero-system` `map` slotunda kullanılır.

    Kullanım:  <x-ui.system-map core="Core" :nodes="[['side' => 'top', 'label' => 'Sales', 'caption' => 'Orders', 'icon' => 'cart']]" :labels="['top' => 'Domains']" />
    Props:     core    Merkezin etiketi (en çok 16 karakter, en çok iki satır)
               nodes   Düğümler: [side (top | start | end | bottom), label (zorunlu, en çok 16 karakter), caption (en çok 20 karakter), icon (SystemMap::ICONS anahtarı)];
                       kenar başına en çok beş düğüm; etiketsiz düğüm atılır
               labels  Kenar başlıkları: top, start, end, bottom (en çok 32 karakter); boş başlık basılmaz
               label   Listenin erişilebilir adı
--}}
@use('App\Support\DesignSystem\SystemMap')

@props([
    'core' => '',
    'nodes' => [],
    'labels' => [],
    'label' => null,
])

@php
    $sides = SystemMap::sides($nodes, $labels);
    $map = SystemMap::layout($sides);
    $hub = SystemMap::core();
    $coreLines = SystemMap::coreLines((string) $core);
    $cycle = SystemMap::cycle();
    $uid = 'sm-'.substr(md5(json_encode([$core, $sides])), 0, 8);
    $hasNodes = count($map['nodes']) > 0;
@endphp

@if ($hasNodes)
    <div {{ $attributes->class(['ui-system-map']) }}>
        <svg class="ui-sm-svg" viewBox="0 0 {{ SystemMap::WIDTH }} {{ SystemMap::HEIGHT }}" focusable="false" aria-hidden="true">
            <defs>
                <linearGradient id="{{ $uid }}-spine" x1="0" y1="0" x2="1" y2="0">
                    <stop class="ui-sm-stop" offset="0" data-level="0" />
                    <stop class="ui-sm-stop" offset="0.5" data-level="1" />
                    <stop class="ui-sm-stop" offset="1" data-level="0" />
                </linearGradient>
                <radialGradient id="{{ $uid }}-aura" cx="0.5" cy="0.5" r="0.5">
                    <stop class="ui-sm-stop" data-tone="aura" offset="0" data-level="2" />
                    <stop class="ui-sm-stop" data-tone="aura" offset="1" data-level="0" />
                </radialGradient>
            </defs>

            {{-- Merkez çevresinde yumuşak hâle ve omurga ışığı --}}
            <ellipse class="ui-sm-aura" cx="{{ $hub['x'] }}" cy="{{ $hub['y'] }}" rx="{{ $hub['radius'] * 3 }}" ry="{{ $hub['radius'] * 1.9 }}" fill="url(#{{ $uid }}-aura)" />
            <rect class="ui-sm-beam" x="{{ $map['spine']['start'] - 90 }}" y="{{ $map['spine']['y'] - 1 }}" width="{{ $map['spine']['end'] - $map['spine']['start'] + 180 }}" height="2" fill="url(#{{ $uid }}-spine)" />

            {{-- Kenar başlıkları --}}
            @foreach ($map['groups'] as $group)
                <text class="ui-sm-group" x="{{ $group['x'] }}" y="{{ $group['y'] }}" text-anchor="middle">{{ $group['label'] }}</text>
            @endforeach

            {{-- Yollar: her kenarda düğümden merkeze kesikli iz --}}
            @foreach ($map['nodes'] as $node)
                <path class="ui-sm-track" d="{{ $node['path'] }}" data-side="{{ $node['side'] }}" />
            @endforeach

            {{-- Omurga kapsülleri: merkeze yaklaştıkça solan süs işaretleri --}}
            @foreach ($map['capsules'] as $capsule)
                <rect class="ui-sm-capsule" x="{{ $capsule['x'] - 7 }}" y="{{ $map['spine']['y'] - 11 }}" width="14" height="22" rx="7" opacity="{{ $capsule['opacity'] }}" />
            @endforeach

            {{-- Hareket: yollar boyunca akan parçacıklar (hareket azaltmada gizlenir) --}}
            <g class="ui-sm-motion">
                @foreach ($map['particles'] as $particle)
                    <circle class="ui-sm-particle" r="2.4" opacity="0">
                        <animateMotion dur="{{ $cycle }}s" begin="{{ $particle['begin'] }}s" repeatCount="indefinite" path="{{ $particle['path'] }}" rotate="auto" />
                        <animate attributeName="opacity" dur="{{ $cycle }}s" begin="{{ $particle['begin'] }}s" repeatCount="indefinite" values="0;0;0.9;0.9;0;0" keyTimes="0;0.04;0.14;0.78;0.92;1" />
                    </circle>
                @endforeach
            </g>

            {{-- Merkez: iç içe halkalar ve etiket --}}
            <g class="ui-sm-core">
                <circle class="ui-sm-core-ring" cx="{{ $hub['x'] }}" cy="{{ $hub['y'] }}" r="{{ $hub['radius'] + 12 }}" />
                <circle class="ui-sm-core-disc" cx="{{ $hub['x'] }}" cy="{{ $hub['y'] }}" r="{{ $hub['radius'] }}" />
                @foreach ($coreLines as $lineIndex => $line)
                    <text class="ui-sm-core-label" x="{{ $hub['x'] }}" y="{{ $hub['y'] + ($lineIndex - (count($coreLines) - 1) / 2) * 17 }}" text-anchor="middle" dominant-baseline="central">{{ $line }}</text>
                @endforeach
            </g>

            {{-- Düğümler: nabız halkası, daire, simge, etiket ve alt yazı --}}
            @foreach ($map['nodes'] as $node)
                <g class="ui-sm-node" data-side="{{ $node['side'] }}">
                    <circle class="ui-sm-pulse" cx="{{ $node['x'] }}" cy="{{ $node['y'] }}" r="{{ SystemMap::NODE_RADIUS }}" opacity="0">
                        <animate attributeName="r" dur="{{ $cycle }}s" begin="{{ $node['delay'] }}s" repeatCount="indefinite" values="{{ SystemMap::NODE_RADIUS }};{{ SystemMap::NODE_RADIUS + 12 }};{{ SystemMap::NODE_RADIUS + 12 }}" keyTimes="0;0.5;1" />
                        <animate attributeName="opacity" dur="{{ $cycle }}s" begin="{{ $node['delay'] }}s" repeatCount="indefinite" values="0.5;0;0" keyTimes="0;0.5;1" />
                    </circle>
                    <circle class="ui-sm-node-disc" cx="{{ $node['x'] }}" cy="{{ $node['y'] }}" r="{{ SystemMap::NODE_RADIUS }}" />
                    <g class="ui-sm-icon" transform="translate({{ $node['x'] - 9 }} {{ $node['y'] - 9 }}) scale(0.75)">{!! SystemMap::iconMarkup($node['icon']) !!}</g>
                    <text class="ui-sm-label" x="{{ $node['text']['x'] }}" y="{{ $node['text']['y'] }}" text-anchor="{{ $node['text']['anchor'] }}">{{ $node['label'] }}</text>
                    @if ($node['caption'] !== '')
                        <text class="ui-sm-caption" x="{{ $node['text']['x'] }}" y="{{ $node['text']['y'] }}" dy="1.45em" text-anchor="{{ $node['text']['anchor'] }}">{{ $node['caption'] }}</text>
                    @endif
                </g>
            @endforeach
        </svg>

        {{-- Metin ikizi: aynı düğümler kenar başlığıyla; her genişlikte yalnız ekran okuyucuya açık --}}
        <div class="ui-sm-groups ui-sr-only" role="group" @if ($label) aria-label="{{ $label }}" @endif>
            @foreach (SystemMap::SIDES as $side)
                @if (count($sides[$side]['nodes']) > 0)
                    <div class="ui-sm-groups-item" data-side="{{ $side }}">
                        @if ($sides[$side]['label'] !== '')
                            <p class="ui-sm-groups-title">{{ $sides[$side]['label'] }}</p>
                        @endif
                        <x-ui.list size="sm">
                            @foreach ($sides[$side]['nodes'] as $node)
                                <x-ui.list.item>
                                    <span class="ui-sm-groups-name">{{ $node['label'] }}</span>
                                    @if ($node['caption'] !== '')
                                        <span class="ui-sm-groups-note">{{ $node['caption'] }}</span>
                                    @endif
                                </x-ui.list.item>
                            @endforeach
                        </x-ui.list>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
@endif
