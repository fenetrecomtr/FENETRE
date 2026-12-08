{{--
    B grubu section'ların ortak eylem satırı: bağlantı biçimli düğmeler (`x-ui.button`; ayrı bir düğme sistemi yoktur).

    Props:  actions  Liste; her öğe: label (zorunlu), href (zorunlu), variant (`x-ui.button` varyantı: default|secondary|outline|ghost|destructive|link;
                     varsayılan: ilk öğe default, kalanlar outline), icon (isteğe bağlı Heroicons adı; metnin sonunda),
                     external (true ise yeni sekme + rel ve ekran okuyucu notu; düğme üretir)
    Düğmeler gerçek <a> öğesidir.
--}}
@props([
    'actions' => [],
])

@if (count($actions) > 0)
    <div {{ $attributes->merge(['class' => 'ui-sb-actions']) }}>
        @foreach ($actions as $index => $action)
            <x-ui.button
                :href="$action['href']"
                :variant="$action['variant'] ?? ($index === 0 ? 'default' : 'outline')"
                :icon-trailing="$action['icon'] ?? null"
                :external="(bool) ($action['external'] ?? false)"
            >{{ $action['label'] }}</x-ui.button>
        @endforeach
    </div>
@endif
