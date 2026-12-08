{{--
    Ölçek tutarlılığı kanıtı: her ölçü token'dan beklenen değerle yan yana yazılır; JS açıkken tarayıcının GERÇEK hesaplanmış değeri ölçülür
    ve beklenenle karşılaştırılır. Pencereyi daraltıp genişleterek (ya da TV/4K genişliğinde açarak) ölçülen değerlerin değişmediği görülür.
    JS'siz sayfa beklenen sütunuyla tam gelir; ölçüm yalnız iyileştirmedir (resources/js/ds/styleguide.js).
--}}
@extends('ds.styleguide.shell')

@use('App\Support\DesignSystem\TokenCatalog')

@section('title', __('ds_styleguide.pages.scale').' · '.__('ds_styleguide.title'))

@php
    $typeClasses = ['xs' => 'text-xs', 'sm' => 'text-sm', 'base' => 'text-base', 'lg' => 'text-lg', 'xl' => 'text-xl', '2xl' => 'text-2xl'];
    $sizes = ['sm', 'md', 'lg'];
    $iconSizes = ['xs', 'sm', 'md', 'lg'];
    $hitMin = TokenCatalog::pixels($tokens->value('hit-min'));
    $hitMinRem = $tokens->value('hit-min');
    $name = fn (string $key, ?string $size = null): string => trim(__('ds_styleguide.scale.names.'.$key).' '.$size);
@endphp

@section('page')
    {{-- Canlı görünüm penceresi --}}
    <x-ui.styleguide.specimen id="viewport" :title="__('ds_styleguide.groups.scale.viewport')" :description="__('ds_styleguide.notes.viewport')" layout="stack">
        <x-ui.stat.group :columns="3">
            <x-ui.stat variant="card" :label="__('ds_styleguide.scale.viewport_width')" value="—" data-sg-viewport="width" />
            <x-ui.stat variant="card" :label="__('ds_styleguide.scale.pixel_ratio')" value="—" data-sg-viewport="ratio" />
            <x-ui.stat variant="card" :label="__('ds_styleguide.scale.checks')" value="—" data-sg-summary />
        </x-ui.stat.group>
        <x-ui.callout variant="info" :title="__('ds_styleguide.scale.how_title')">{{ __('ds_styleguide.scale.how_text') }}</x-ui.callout>
    </x-ui.styleguide.specimen>

    {{-- Yazı ölçeği --}}
    <x-ui.styleguide.specimen id="typography" :title="__('ds_styleguide.groups.scale.typography')" :description="__('ds_styleguide.notes.scale_typography')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.scale.typography')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.element') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.expected') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.measured') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.status') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                <x-ui.styleguide.probe-row :expected="__('ds_styleguide.scale.follows_preference')">
                    <code class="sg-code" data-sg-probe data-sg-target="root" data-sg-props="font-size" data-sg-expect-rem="1">html</code>
                </x-ui.styleguide.probe-row>
                @foreach ($tokens->typeScale() as $step => $metrics)
                    @php($rem = $tokens->value('text-'.$step).','.$tokens->value('text-'.$step.'--line-height'))
                    <x-ui.styleguide.probe-row :expected="$metrics['size'].' / '.$metrics['line']">
                        <span class="{{ $typeClasses[$step] ?? '' }}" data-sg-probe data-sg-props="font-size,line-height" data-sg-expect-rem="{{ $rem }}">text-{{ $step }} · {{ __('ds_styleguide.s.title') }}</span>
                    </x-ui.styleguide.probe-row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    </x-ui.styleguide.specimen>

    {{-- Kontrol yükseklikleri --}}
    <x-ui.styleguide.specimen id="controls" :title="__('ds_styleguide.groups.scale.controls')" :description="__('ds_styleguide.notes.scale_controls')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.scale.controls')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.element') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.expected') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.measured') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.status') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($sizes as $size)
                    @php($rem = $tokens->value('control-'.$size))
                    <x-ui.styleguide.probe-row :label="$name('button', $size)" :expected="TokenCatalog::pixels($rem)">
                        <x-ui.button :size="$size" data-sg-probe data-sg-props="height" data-sg-expect-rem="{{ $rem }}">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
                    </x-ui.styleguide.probe-row>
                @endforeach
                @foreach ($sizes as $size)
                    @php($rem = $tokens->value('badge-'.$size))
                    <x-ui.styleguide.probe-row :label="$name('badge', $size)" :expected="TokenCatalog::pixels($rem)">
                        <x-ui.badge :size="$size" data-sg-probe data-sg-props="height" data-sg-expect-rem="{{ $rem }}">{{ __('ds_styleguide.s.action_primary') }}</x-ui.badge>
                    </x-ui.styleguide.probe-row>
                @endforeach
                @php($rem = $tokens->value('prose-leading'))
                <x-ui.styleguide.probe-row :label="$name('prose')" :expected="TokenCatalog::pixels($rem)">
                    <x-ui.prose><p data-sg-probe data-sg-props="line-height" data-sg-expect-rem="{{ $rem }}">{{ __('ds_styleguide.s.title') }}</p></x-ui.prose>
                </x-ui.styleguide.probe-row>
                @foreach ($sizes as $size)
                    @php($rem = $tokens->value('control-'.$size))
                    <x-ui.styleguide.probe-row :label="$name('input', $size)" :expected="TokenCatalog::pixels($rem)">
                        <x-ui.input :size="$size" :aria-label="__('ds_styleguide.s.field_name')" :placeholder="__('ds_styleguide.s.field_name')" data-sg-probe data-sg-props="height" data-sg-expect-rem="{{ $rem }}" />
                    </x-ui.styleguide.probe-row>
                @endforeach
                @foreach ($sizes as $size)
                    @php($rem = $tokens->value('avatar-'.$size))
                    <x-ui.styleguide.probe-row :label="$name('avatar', $size)" :expected="TokenCatalog::pixels($rem).' × '.TokenCatalog::pixels($rem)">
                        <x-ui.avatar :size="$size" :name="__('ds_styleguide.s.field_name')" data-sg-probe data-sg-props="width,height" data-sg-expect-rem="{{ $rem }},{{ $rem }}" />
                    </x-ui.styleguide.probe-row>
                @endforeach
                @php($rem = $tokens->value('check-size'))
                <x-ui.styleguide.probe-row :label="$name('checkbox')" :expected="TokenCatalog::pixels($rem).' × '.TokenCatalog::pixels($rem)">
                    <input type="checkbox" class="ui-checkbox" aria-label="{{ __('ds_styleguide.s.field_name') }}" data-sg-probe data-sg-props="width,height" data-sg-expect-rem="{{ $rem }},{{ $rem }}">
                </x-ui.styleguide.probe-row>
                @php($width = $tokens->value('switch-width'))
                @php($height = $tokens->value('switch-height'))
                <x-ui.styleguide.probe-row :label="$name('switch')" :expected="TokenCatalog::pixels($width).' × '.TokenCatalog::pixels($height)">
                    <input type="checkbox" role="switch" class="ui-switch" aria-label="{{ __('ds_styleguide.s.field_name') }}" data-sg-probe data-sg-props="width,height" data-sg-expect-rem="{{ $width }},{{ $height }}">
                </x-ui.styleguide.probe-row>
            </x-ui.table.body>
        </x-ui.table>
    </x-ui.styleguide.specimen>

    {{-- İkon boyutları --}}
    <x-ui.styleguide.specimen id="icons" :title="__('ds_styleguide.groups.scale.icons')" :description="__('ds_styleguide.notes.scale_icons')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.scale.icons')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.element') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.expected') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.measured') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.status') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($iconSizes as $size)
                    @php($rem = $tokens->value('icon-'.$size))
                    <x-ui.styleguide.probe-row :label="$name('icon', $size)" :expected="TokenCatalog::pixels($rem).' × '.TokenCatalog::pixels($rem)">
                        <x-ui.icon name="sparkles" :size="$size" data-sg-probe data-sg-props="width,height" data-sg-expect-rem="{{ $rem }},{{ $rem }}" />
                    </x-ui.styleguide.probe-row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    </x-ui.styleguide.specimen>

    {{-- Dokunma alanı --}}
    <x-ui.styleguide.specimen id="hitarea" :title="__('ds_styleguide.groups.scale.hitarea')" :description="__('ds_styleguide.notes.scale_hitarea')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.scale.hitarea')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.element') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.visual') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.expected') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.measured') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.scale.status') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                <x-ui.styleguide.probe-row visual :label="$name('button', 'icon-sm')" :expected="__('ds_styleguide.scale.at_least', ['size' => $hitMin])">
                    <x-ui.button size="icon-sm" variant="outline" icon="plus" :label="__('ds_styleguide.s.action_add')" class="sg-hit-demo" data-sg-probe data-sg-props="width,height" data-sg-pseudo="::after" data-sg-min-rem="{{ $hitMinRem }}" />
                </x-ui.styleguide.probe-row>
                <x-ui.styleguide.probe-row visual :label="$name('button', 'sm')" :expected="__('ds_styleguide.scale.at_least', ['size' => $hitMin])">
                    <x-ui.button size="sm" variant="outline" class="sg-hit-demo" data-sg-probe data-sg-props="width,height" data-sg-pseudo="::after" data-sg-min-rem="{{ $hitMinRem }}">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
                </x-ui.styleguide.probe-row>
                <x-ui.styleguide.probe-row visual :label="$name('button', 'md')" :expected="__('ds_styleguide.scale.at_least', ['size' => $hitMin])">
                    <x-ui.button size="md" variant="outline" class="sg-hit-demo" data-sg-probe data-sg-props="width,height" data-sg-pseudo="::after" data-sg-min-rem="{{ $hitMinRem }}">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
                </x-ui.styleguide.probe-row>
            </x-ui.table.body>
        </x-ui.table>
    </x-ui.styleguide.specimen>

    {{-- Kurallar --}}
    <x-ui.styleguide.specimen id="rules" :title="__('ds_styleguide.groups.scale.rules')" :description="__('ds_styleguide.notes.rules')" layout="stack">
        <x-ui.list variant="boxed">
            @foreach (trans('ds_styleguide.scale.rules') as $rule)
                <x-ui.list.item :title="$rule['title']" :description="$rule['text']" icon="check-circle" />
            @endforeach
        </x-ui.list>
    </x-ui.styleguide.specimen>
@endsection
