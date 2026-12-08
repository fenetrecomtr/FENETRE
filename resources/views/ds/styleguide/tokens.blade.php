{{-- Token sayfası: renk, kontrast çiftleri, tipografi, boşluk, yarıçap, gölge, kontrol/ikon boyutu, hareket, yerleşim ve tokens.css'in tamamı. Değerler tokens.css'ten okunur. --}}
@extends('ds.styleguide.shell')

@use('App\Support\DesignSystem\TokenCatalog')
@use('App\Support\Pwa\Color')
@use('Illuminate\Support\Number')

@section('title', __('ds_styleguide.pages.tokens').' · '.__('ds_styleguide.title'))

@php
    // Renk grupları: token adı => kutu sınıfları. Sınıf adları tam yazılır ki Tailwind kaynak taraması bulsun.
    $colorGroups = [
        'surfaces' => [
            'background' => 'bg-background text-foreground',
            'card' => 'bg-card text-card-foreground',
            'popover' => 'bg-popover text-popover-foreground',
            'muted' => 'bg-muted text-muted-foreground',
            'muted-hover' => 'bg-muted-hover text-foreground',
            'secondary' => 'bg-secondary text-secondary-foreground',
            'secondary-hover' => 'bg-secondary-hover text-secondary-foreground',
            'accent' => 'bg-accent text-accent-foreground',
            'featured-surface' => 'bg-featured-surface text-foreground',
        ],
        'text' => [
            'foreground' => 'bg-foreground text-background',
            'muted-foreground' => 'bg-muted-foreground text-background',
        ],
        'lines' => [
            'border' => 'bg-border text-foreground',
            'border-strong' => 'bg-border-strong text-foreground',
            'input' => 'bg-input text-foreground',
            'input-hover' => 'bg-input-hover text-background',
            'ring' => 'bg-ring text-primary-foreground',
        ],
        'brand' => [
            'primary' => 'bg-primary text-primary-foreground',
            'primary-hover' => 'bg-primary-hover text-primary-foreground',
            'primary-soft' => 'bg-primary-soft text-primary-soft-foreground',
        ],
        'status' => [
            'destructive' => 'bg-destructive text-destructive-foreground',
            'destructive-hover' => 'bg-destructive-hover text-destructive-foreground',
            'destructive-soft' => 'bg-destructive-soft text-destructive-soft-foreground',
            'success' => 'bg-success text-success-foreground',
            'success-soft' => 'bg-success-soft text-success-soft-foreground',
            'warning' => 'bg-warning text-warning-foreground',
            'warning-soft' => 'bg-warning-soft text-warning-soft-foreground',
            'info' => 'bg-info text-info-foreground',
            'info-hover' => 'bg-info-hover text-info-foreground',
            'info-soft' => 'bg-info-soft text-info-soft-foreground',
        ],
    ];

    // Yazı ölçeği: basamak => sınıf; ağırlık => sınıf.
    $typeClasses = ['xs' => 'text-xs', 'sm' => 'text-sm', 'base' => 'text-base', 'lg' => 'text-lg', 'xl' => 'text-xl', '2xl' => 'text-2xl'];
    $weightClasses = ['normal' => 'font-normal', 'medium' => 'font-medium', 'semibold' => 'font-semibold'];

    // Boşluk ölçeği: çarpan => genişlik sınıfı (1 birim = 4px; ölçek çeyrek birimlerle ilerler).
    $spacingClasses = [
        '0.5' => 'w-0.5', '1' => 'w-1', '1.5' => 'w-1.5', '2' => 'w-2', '3' => 'w-3', '4' => 'w-4', '5' => 'w-5', '6' => 'w-6',
        '8' => 'w-8', '10' => 'w-10', '12' => 'w-12', '16' => 'w-16', '20' => 'w-20', '24' => 'w-24',
    ];

    // Kontrast çiftleri: metin rengi satırları x yaygın yüzey sütunları; alt sınır metin için 4,5:1, kenar/halka için 3:1.
    $contrastText = ['foreground' => 4.5, 'muted-foreground' => 4.5, 'destructive' => 4.5, 'success' => 4.5, 'warning' => 4.5, 'info' => 4.5, 'input' => 3.0, 'ring' => 3.0];
    $contrastSurfaces = ['background', 'muted', 'secondary', 'secondary-hover', 'accent', 'featured-surface'];
    $ratio = fn (string $text, string $surface): float => Color::contrast($tokens->color('color-'.$text), $tokens->color('color-'.$surface));
    // Kenar ve halka yalnız kap/form yüzeylerinde kullanılır (hover yüzeylerinde değil): kapsam dışı hücre tire gösterir.
    $borderSurfaces = ['background', 'muted', 'secondary', 'accent'];

    $radiusClasses = ['xs' => 'rounded-xs', 'sm' => 'rounded-sm', 'md' => 'rounded-md', 'lg' => 'rounded-lg', 'xl' => 'rounded-xl', 'full' => 'rounded-full'];
    $shadowClasses = ['xs' => 'shadow-xs', 'sm' => 'shadow-sm', 'md' => 'shadow-md', 'lg' => 'shadow-lg'];
    $controlClasses = ['sm' => 'h-control-sm', 'md' => 'h-control-md', 'lg' => 'h-control-lg'];
    $iconClasses = ['xs' => 'size-icon-xs', 'sm' => 'size-icon-sm', 'md' => 'size-icon-md', 'lg' => 'size-icon-lg'];
    $motionClasses = ['spin' => 'animate-spin sg-dot-ring', 'pulse' => 'animate-pulse'];
    $copy = trans('ds_styleguide.tokens_page');
@endphp

@section('page')
    {{-- Renkler --}}
    <x-ui.styleguide.specimen id="colors" :title="__('ds_styleguide.groups.tokens.colors')" :description="__('ds_styleguide.notes.colors')" layout="stack">
        @foreach ($colorGroups as $group => $swatches)
            <div class="sg-subgroup">
                <x-ui.heading level="3" size="sm" tone="muted">{{ __('ds_styleguide.color_groups.'.$group) }}</x-ui.heading>
                <div class="sg-swatch-grid">
                    @foreach ($swatches as $name => $classes)
                        <x-ui.styleguide.swatch :name="$name" :value="$tokens->value('color-'.$name)" :classes="$classes" />
                    @endforeach
                </div>
            </div>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Kontrast çiftleri: tokens.css'ten hesaplanır, DesignTokenTest ile aynı çiftler korunur --}}
    <x-ui.styleguide.specimen id="contrast" :title="__('ds_styleguide.groups.tokens.contrast')" :description="__('ds_styleguide.notes.contrast')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.tokens.contrast')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ $copy['columns']['text'] }}</x-ui.table.head>
                    @foreach ($contrastSurfaces as $surface)
                        <x-ui.table.head>{{ $surface }}</x-ui.table.head>
                    @endforeach
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($contrastText as $text => $minimum)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="$copy['columns']['text']"><code class="sg-code">{{ $text }}</code></x-ui.table.cell>
                        @foreach ($contrastSurfaces as $surface)
                            <x-ui.table.cell :label="$surface">{{ $minimum < 4.5 && ! in_array($surface, $borderSurfaces, true) ? '—' : Number::format($ratio($text, $surface), 2, locale: app()->getLocale()).' : 1' }}</x-ui.table.cell>
                        @endforeach
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>

        <x-ui.callout variant="info" :title="$copy['status_title']">{{ $copy['status_text'] }}</x-ui.callout>
    </x-ui.styleguide.specimen>

    {{-- Tipografi --}}
    <x-ui.styleguide.specimen id="typography" :title="__('ds_styleguide.groups.tokens.typography')" :description="__('ds_styleguide.notes.typography')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.tokens.typography')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.token') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.size') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.line_height') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.preview') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($tokens->typeScale() as $step => $metrics)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.token')"><code class="sg-code">text-{{ $step }}</code></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.size')">{{ $tokens->value('text-'.$step) }} · {{ $metrics['size'] }}</x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.line_height')">{{ $tokens->value('text-'.$step.'--line-height') }} · {{ $metrics['line'] }}</x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.preview')"><span class="{{ $typeClasses[$step] ?? '' }}">{{ __('ds_styleguide.s.pangram') }}</span></x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>

        <div class="sg-row">
            @foreach ($weightClasses as $weight => $class)
                <p class="sg-weight {{ $class }}"><code class="sg-code">{{ $weight }}</code> {{ __('ds_styleguide.s.title') }}</p>
            @endforeach
        </div>

        <div class="sg-row">
            <p class="font-sans text-lg"><code class="sg-code">font-sans</code> {{ __('ds_styleguide.s.title') }}</p>
            <p class="font-mono text-lg"><code class="sg-code">font-mono</code> {{ __('ds_styleguide.s.title') }}</p>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Boşluk --}}
    <x-ui.styleguide.specimen id="spacing" :title="__('ds_styleguide.groups.tokens.spacing')" :description="__('ds_styleguide.notes.spacing')" layout="stack">
        @foreach ($spacingClasses as $step => $class)
            <div class="sg-bar-row">
                <code class="sg-code sg-bar-label">{{ $step }}</code>
                <span class="sg-bar {{ $class }}" aria-hidden="true"></span>
                <span class="sg-bar-value">{{ (float) $step * 4 }}px</span>
            </div>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Yarıçap --}}
    <x-ui.styleguide.specimen id="radius" :title="__('ds_styleguide.groups.tokens.radius')" :description="__('ds_styleguide.notes.radius')">
        @foreach ($radiusClasses as $name => $class)
            <figure class="sg-sample">
                <div class="sg-box {{ $class }}" aria-hidden="true"></div>
                <figcaption><code class="sg-code">{{ $name }}</code> <span class="sg-bar-value">{{ TokenCatalog::pixels($tokens->value('radius-'.$name)) }}</span></figcaption>
            </figure>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Gölge --}}
    <x-ui.styleguide.specimen id="shadows" :title="__('ds_styleguide.groups.tokens.shadows')" :description="__('ds_styleguide.notes.shadows')">
        @foreach ($shadowClasses as $name => $class)
            <figure class="sg-sample">
                <div class="sg-box sg-box-raised rounded-md {{ $class }}" aria-hidden="true"></div>
                <figcaption>
                    <code class="sg-code">{{ $name }}</code> <span class="sg-bar-value">{{ $copy['shadow_roles'][$name] }}</span>
                    <code class="sg-bar-value sg-sample-value">{{ $tokens->value('shadow-'.$name) }}</code>
                </figcaption>
            </figure>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Kontrol yükseklikleri ve dokunma alanı --}}
    <x-ui.styleguide.specimen id="controls" :title="__('ds_styleguide.groups.tokens.controls')" :description="__('ds_styleguide.notes.controls')" layout="stack">
        <div class="sg-row sg-row-end">
            @foreach ($controlClasses as $size => $class)
                <figure class="sg-sample">
                    <div class="sg-box sg-box-wide {{ $class }}" aria-hidden="true"></div>
                    <figcaption><code class="sg-code">{{ $size }}</code> <span class="sg-bar-value">{{ TokenCatalog::pixels($tokens->value('control-'.$size)) }}</span></figcaption>
                </figure>
            @endforeach
        </div>

        <div class="sg-row">
            <x-ui.button size="sm">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.button size="md">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.button size="lg">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.input size="sm" :aria-label="__('ds_styleguide.s.field_name')" :placeholder="__('ds_styleguide.s.field_name')" />
            <x-ui.input size="md" :aria-label="__('ds_styleguide.s.field_name')" :placeholder="__('ds_styleguide.s.field_name')" />
            <x-ui.input size="lg" :aria-label="__('ds_styleguide.s.field_name')" :placeholder="__('ds_styleguide.s.field_name')" />
        </div>

        <x-ui.callout variant="default" :title="__('ds_styleguide.hit_area.title')">
            {{ __('ds_styleguide.hit_area.text', ['size' => TokenCatalog::pixels($tokens->value('hit-min'))]) }}
        </x-ui.callout>

        <div class="sg-row">
            <x-ui.button size="icon-sm" variant="outline" icon="plus" :label="__('ds_styleguide.hit_area.demo')" class="sg-hit-demo" />
            <span class="sg-bar-value">{{ __('ds_styleguide.hit_area.demo') }}</span>
        </div>
    </x-ui.styleguide.specimen>

    {{-- İkon boyutları --}}
    <x-ui.styleguide.specimen id="icons" :title="__('ds_styleguide.groups.tokens.icons')" :description="__('ds_styleguide.notes.icons')">
        @foreach ($iconClasses as $size => $class)
            <figure class="sg-sample">
                <div class="sg-icon-frame" aria-hidden="true">
                    <x-ui.icon name="sparkles" :size="$size" />
                </div>
                <figcaption><code class="sg-code">{{ $size }}</code> <span class="sg-bar-value">{{ TokenCatalog::pixels($tokens->value('icon-'.$size)) }}</span></figcaption>
            </figure>
        @endforeach
        <figure class="sg-sample">
            <div class="sg-icon-frame" aria-hidden="true">
                <x-ui.icon name="check-circle" />
            </div>
            <figcaption><code class="sg-code">{{ __('ds_styleguide.labels.icon_set') }}</code></figcaption>
        </figure>
    </x-ui.styleguide.specimen>

    {{-- Hareket --}}
    <x-ui.styleguide.specimen id="motion" :title="__('ds_styleguide.groups.tokens.motion')" :description="__('ds_styleguide.notes.motion')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.tokens.motion')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.token') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.value') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($tokens->group('duration') as $name => $value)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.token')"><code class="sg-code">duration-{{ $name }}</code></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.value')">{{ $value }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
                @foreach ($tokens->group('ease') as $name => $value)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.token')"><code class="sg-code">ease-{{ $name }}</code></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.value')"><code class="sg-code">{{ $value }}</code></x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>

        <div class="sg-row">
            @foreach (['fast', 'base', 'slow'] as $speed)
                <figure class="sg-sample">
                    <button type="button" class="sg-slide" data-duration="{{ $speed }}" aria-label="{{ $copy['play'] }}: duration-{{ $speed }}"></button>
                    <figcaption><code class="sg-code">duration-{{ $speed }}</code> <span class="sg-bar-value">{{ $tokens->value('duration-'.$speed) }}</span></figcaption>
                </figure>
            @endforeach
        </div>
        <x-ui.text variant="small" tone="muted">{{ $copy['play_hint'] }}</x-ui.text>

        <div class="sg-row">
            @foreach ($motionClasses as $name => $class)
                <figure class="sg-sample">
                    <div class="sg-dot {{ $class }}" aria-hidden="true"></div>
                    <figcaption><code class="sg-code">animate-{{ $name }}</code></figcaption>
                </figure>
            @endforeach
        </div>
    </x-ui.styleguide.specimen>

    {{-- Yerleşim sabitleri --}}
    <x-ui.styleguide.specimen id="layout" :title="__('ds_styleguide.groups.tokens.layout')" :description="__('ds_styleguide.notes.layout')" layout="stack">
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => __('ds_styleguide.groups.tokens.layout')])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.token') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.value') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.pixels') }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach (['container' => $tokens->group('container'), 'breakpoint' => $tokens->group('breakpoint'), 'section-pad' => $tokens->group('section-pad')] as $prefix => $group)
                    @foreach ($group as $name => $value)
                        <x-ui.table.row>
                            <x-ui.table.cell :label="__('ds_styleguide.labels.token')"><code class="sg-code">{{ $prefix }}-{{ $name }}</code></x-ui.table.cell>
                            <x-ui.table.cell :label="__('ds_styleguide.labels.value')">{{ $value }}</x-ui.table.cell>
                            <x-ui.table.cell :label="__('ds_styleguide.labels.pixels')">{{ TokenCatalog::pixels($value) }}</x-ui.table.cell>
                        </x-ui.table.row>
                    @endforeach
                @endforeach
                @foreach (['header-height', 'tabbar-height', 'gutter', 'gutter-wide'] as $name)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.token')"><code class="sg-code">{{ $name }}</code></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.value')">{{ $tokens->value($name) }}</x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.pixels')">{{ TokenCatalog::pixels($tokens->value($name)) }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>

        {{-- Katman sırası: alttan üste; her basamağın kullanıldığı yer --}}
        <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => $copy['reference_groups']['layering']])">
            <x-ui.table.header>
                <x-ui.table.row>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.token') }}</x-ui.table.head>
                    <x-ui.table.head>{{ __('ds_styleguide.labels.value') }}</x-ui.table.head>
                    <x-ui.table.head>{{ $copy['columns']['role'] }}</x-ui.table.head>
                </x-ui.table.row>
            </x-ui.table.header>
            <x-ui.table.body>
                @foreach ($tokens->group('z') as $name => $value)
                    <x-ui.table.row>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.token')"><code class="sg-code">z-{{ $name }}</code></x-ui.table.cell>
                        <x-ui.table.cell :label="__('ds_styleguide.labels.value')">{{ $value }}</x-ui.table.cell>
                        <x-ui.table.cell :label="$copy['columns']['role']">{{ $copy['z_roles'][$name] ?? '' }}</x-ui.table.cell>
                    </x-ui.table.row>
                @endforeach
            </x-ui.table.body>
        </x-ui.table>
    </x-ui.styleguide.specimen>

    {{-- Tüm token'lar: tokens.css'in tamamı, katmanıyla; her token tam bir grupta --}}
    <x-ui.styleguide.specimen id="reference" :title="__('ds_styleguide.groups.tokens.reference')" :description="__('ds_styleguide.notes.reference')" layout="stack">
        <x-ui.callout variant="default" :title="$copy['usage_title']">{{ $copy['usage_text'] }}</x-ui.callout>

        @foreach ($tokens->reference() as $group => $names)
            <div class="sg-subgroup">
                <x-ui.heading level="3" size="sm" tone="muted">{{ $copy['reference_groups'][$group] }}</x-ui.heading>
                <x-ui.table variant="plain" size="sm" responsive="stack" :label="__('ds_styleguide.labels.table_of', ['name' => $copy['reference_groups'][$group]])">
                    <x-ui.table.header>
                        <x-ui.table.row>
                            <x-ui.table.head>{{ __('ds_styleguide.labels.token') }}</x-ui.table.head>
                            <x-ui.table.head>{{ __('ds_styleguide.labels.value') }}</x-ui.table.head>
                            <x-ui.table.head>{{ $copy['columns']['layer'] }}</x-ui.table.head>
                        </x-ui.table.row>
                    </x-ui.table.header>
                    <x-ui.table.body>
                        @foreach ($names as $name)
                            <x-ui.table.row>
                                <x-ui.table.cell :label="__('ds_styleguide.labels.token')"><code class="sg-code">--{{ $name }}</code></x-ui.table.cell>
                                <x-ui.table.cell :label="__('ds_styleguide.labels.value')"><code class="sg-code">{{ $tokens->value($name) }}</code></x-ui.table.cell>
                                <x-ui.table.cell :label="$copy['columns']['layer']">{{ $tokens->isPrimitive($name) ? $copy['layers']['primitive'] : $copy['layers']['semantic'] }}</x-ui.table.cell>
                            </x-ui.table.row>
                        @endforeach
                    </x-ui.table.body>
                </x-ui.table>
            </div>
        @endforeach
    </x-ui.styleguide.specimen>
@endsection
