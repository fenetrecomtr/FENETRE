{{-- Katman bileşenleri kataloğu: dialog, sheet, alert dialog, popover, menü, seçim listeleri, ipucu, hover kartı, collapsible, toast, komut paleti. --}}
@extends('ds.styleguide.shell')

@section('title', __('ds_styleguide.pages.overlays').' · '.__('ds_styleguide.title'))

@php
    $options = trans('ds_styleguide.s.options');
    $topics = trans('ds_styleguide.s.topics');
    $people = trans('ds_styleguide.s.people');
    $countries = trans('ds_styleguide.overlays.countries');
    $sheetLabels = trans('ds_styleguide.overlays.open_sheet');
    $toastVariants = ['default', 'info', 'success', 'warning', 'destructive'];
    $toastTitles = trans('ds_styleguide.overlays.toast_titles');
    $placementLabels = trans('ds_styleguide.overlays.placements');
    // Popover ve menünün sekiz yerleşimi: değerler teknik adlardır (çevrilmez).
    $popoverPlacements = ['bottom-start', 'bottom', 'bottom-end', 'top-start', 'top', 'top-end', 'right', 'left'];
@endphp

@section('page')
    {{-- Dialog --}}
    <x-ui.styleguide.specimen id="dialog" :names="['dialog', 'overlay-trigger']" :title="__('ds_styleguide.groups.overlays.dialog')" :description="__('ds_styleguide.notes.dialog')">
        <x-ui.overlay-trigger for="sg-dialog" variant="outline">{{ __('ds_styleguide.overlays.open_dialog') }}</x-ui.overlay-trigger>
        <x-ui.dialog id="sg-dialog" :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')">
            <x-ui.field for="sg-dialog-name" :label="__('ds_styleguide.s.field_name')">
                <x-ui.input id="sg-dialog-name" name="dialog-name" autocomplete="off" />
            </x-ui.field>
            <x-slot:footer>
                <form method="dialog" class="sg-row">
                    <x-ui.button variant="outline" type="submit">{{ __('ds.cancel') }}</x-ui.button>
                    <x-ui.button type="submit">{{ __('ds.confirm') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.dialog>
        <x-ui.overlay-trigger for="sg-dialog-lg" variant="outline">{{ __('ds_styleguide.overlays.open_dialog_large') }}</x-ui.overlay-trigger>
        <x-ui.dialog id="sg-dialog-lg" size="lg" :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')">
            <x-ui.list variant="divided">
                @foreach ($topics as $topic)
                    <x-ui.list.item :title="$topic['title']" :description="$topic['text']" />
                @endforeach
            </x-ui.list>
            <x-slot:footer>
                <form method="dialog" class="sg-row">
                    <x-ui.button type="submit">{{ __('ds.close') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.dialog>
    </x-ui.styleguide.specimen>

    {{-- Sheet --}}
    <x-ui.styleguide.specimen id="sheet" :names="['sheet']" :title="__('ds_styleguide.groups.overlays.sheet')" :description="__('ds_styleguide.notes.sheet')">
        @foreach (['right', 'left', 'top', 'bottom'] as $side)
            <x-ui.overlay-trigger :for="'sg-sheet-'.$side" variant="outline">{{ $sheetLabels[$side] }}</x-ui.overlay-trigger>
            <x-ui.sheet :id="'sg-sheet-'.$side" :side="$side" :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')">
                <x-ui.list variant="divided">
                    @foreach ($topics as $topic)
                        <x-ui.list.item :title="$topic['title']" :description="$topic['text']" />
                    @endforeach
                </x-ui.list>
            </x-ui.sheet>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Onay penceresi --}}
    <x-ui.styleguide.specimen id="alertdialog" :names="['alert-dialog']" :title="__('ds_styleguide.groups.overlays.alertdialog')" :description="__('ds_styleguide.notes.alertdialog')">
        <x-ui.overlay-trigger for="sg-alert-dialog" variant="destructive">{{ __('ds_styleguide.s.action_delete') }}</x-ui.overlay-trigger>
        <x-ui.alert-dialog id="sg-alert-dialog" variant="destructive" :title="__('ds_styleguide.overlays.alert_title')" :description="__('ds_styleguide.overlays.alert_text')" :confirm="__('ds_styleguide.s.action_delete')" :cancel="__('ds.cancel')" />
    </x-ui.styleguide.specimen>

    {{-- Popover --}}
    <x-ui.styleguide.specimen id="popover" :names="['popover']" :title="__('ds_styleguide.groups.overlays.popover')" :description="__('ds_styleguide.notes.popover')">
        <x-ui.popover id="sg-popover" variant="outline" chevron>
            <x-slot:trigger>{{ __('ds_styleguide.overlays.open_popover') }}</x-slot:trigger>
            <x-ui.heading level="3" size="sm">{{ __('ds_styleguide.s.title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('ds_styleguide.s.text') }}</x-ui.text>
        </x-ui.popover>
        @foreach ($popoverPlacements as $placement)
            <x-ui.popover :id="'sg-popover-'.$placement" :placement="$placement" variant="outline" size="sm">
                <x-slot:trigger>{{ $placement }}</x-slot:trigger>
                <x-ui.text tone="muted">{{ __('ds_styleguide.s.text') }}</x-ui.text>
            </x-ui.popover>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Açılır menü --}}
    <x-ui.styleguide.specimen id="dropdown" :names="['dropdown-menu', 'dropdown-item', 'dropdown-label', 'dropdown-separator']" :title="__('ds_styleguide.groups.overlays.dropdown')" :description="__('ds_styleguide.notes.dropdown')">
        <x-ui.dropdown-menu id="sg-menu" variant="outline" chevron>
            <x-slot:trigger>{{ __('ds_styleguide.overlays.open_menu') }}</x-slot:trigger>
            <x-ui.dropdown-label>{{ __('ds_styleguide.s.field_settings') }}</x-ui.dropdown-label>
            <x-ui.dropdown-item href="#dropdown" icon="user">{{ $people[0] }}</x-ui.dropdown-item>
            <x-ui.dropdown-item href="#dropdown" icon="cog-6-tooth" shortcut="Ctrl+,">{{ __('ds_styleguide.s.field_settings') }}</x-ui.dropdown-item>
            <x-ui.dropdown-item disabled icon="lock-closed">{{ $options[2] }}</x-ui.dropdown-item>
            <x-ui.dropdown-separator />
            <x-ui.dropdown-item variant="destructive" icon="trash">{{ __('ds_styleguide.s.action_delete') }}</x-ui.dropdown-item>
        </x-ui.dropdown-menu>
        @foreach ($popoverPlacements as $placement)
            <x-ui.dropdown-menu :id="'sg-menu-'.$placement" :placement="$placement" variant="outline" size="sm">
                <x-slot:trigger>{{ $placement }}</x-slot:trigger>
                <x-ui.dropdown-item href="#dropdown" icon="user">{{ $people[0] }}</x-ui.dropdown-item>
                <x-ui.dropdown-item href="#dropdown" icon="cog-6-tooth">{{ __('ds_styleguide.s.field_settings') }}</x-ui.dropdown-item>
            </x-ui.dropdown-menu>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Seçim listeleri --}}
    <x-ui.styleguide.specimen id="selects" :names="['select-menu', 'combobox']" :title="__('ds_styleguide.groups.overlays.selects')" :description="__('ds_styleguide.notes.selects')" layout="grid">
        <x-ui.field for="sg-select" :label="__('ds_styleguide.s.field_plan')">
            <x-ui.select-menu id="sg-select" name="plan" :options="$options" value="1" />
        </x-ui.field>
        <x-ui.field for="sg-select-sm" :label="__('ds_styleguide.s.field_plan')">
            <x-ui.select-menu id="sg-select-sm" name="plan-sm" :options="$options" size="sm" searchable :placeholder="__('ds_styleguide.s.choose')" />
        </x-ui.field>
        <x-ui.field for="sg-select-lg" :label="__('ds_styleguide.s.field_plan')">
            <x-ui.select-menu id="sg-select-lg" name="plan-lg" :options="$options" size="lg" :placeholder="__('ds_styleguide.s.choose')" />
        </x-ui.field>
        <x-ui.field for="sg-combobox" :label="__('ds_styleguide.overlays.field_country')">
            <x-ui.combobox id="sg-combobox" name="country" :options="$countries" />
        </x-ui.field>
    </x-ui.styleguide.specimen>

    {{-- İpucu ve hover kartı --}}
    <x-ui.styleguide.specimen id="tooltip" :names="['tooltip', 'hover-card']" :title="__('ds_styleguide.groups.overlays.tooltip')" :description="__('ds_styleguide.notes.tooltip')">
        <x-ui.hover-card>
            <x-slot:trigger><x-ui.link href="#tooltip">{{ $people[0] }}</x-ui.link></x-slot:trigger>
            <span class="sg-hover-body">
                <x-ui.avatar :name="$people[0]" />
                <span>{{ __('ds_styleguide.s.text') }}</span>
            </span>
        </x-ui.hover-card>
        <x-ui.hover-card placement="bottom" align="center">
            <x-slot:trigger><x-ui.link href="#tooltip">{{ $people[2] }}</x-ui.link></x-slot:trigger>
            <span class="sg-hover-body">
                <x-ui.avatar :name="$people[2]" />
                <span>{{ __('ds_styleguide.s.text') }}</span>
            </span>
        </x-ui.hover-card>
        <x-ui.hover-card placement="top" align="end">
            <x-slot:trigger><x-ui.link href="#tooltip">{{ $people[1] }}</x-ui.link></x-slot:trigger>
            <span class="sg-hover-body">
                <x-ui.avatar :name="$people[1]" />
                <span>{{ __('ds_styleguide.s.text') }}</span>
            </span>
        </x-ui.hover-card>
        @foreach (['right', 'top', 'bottom', 'left'] as $placement)
            <x-ui.tooltip :text="__('ds_styleguide.overlays.tip')" :placement="$placement">
                <x-ui.button variant="outline" size="sm">{{ $placementLabels[$placement] }}</x-ui.button>
            </x-ui.tooltip>
        @endforeach
    </x-ui.styleguide.specimen>

    {{-- Collapsible --}}
    <x-ui.styleguide.specimen id="collapsible" :names="['collapsible']" :title="__('ds_styleguide.groups.overlays.collapsible')" :description="__('ds_styleguide.notes.collapsible')">
        <x-ui.collapsible>
            <x-slot:trigger>{{ __('ds_styleguide.overlays.show_details') }}</x-slot:trigger>
            <x-ui.text tone="muted">{{ __('ds_styleguide.s.text') }}</x-ui.text>
        </x-ui.collapsible>
    </x-ui.styleguide.specimen>

    {{-- Toast --}}
    <x-ui.styleguide.specimen id="toast" :names="['toast', 'toaster']" :title="__('ds_styleguide.groups.overlays.toast')" :description="__('ds_styleguide.notes.toast')" layout="stack">
        <div class="sg-row">
            @foreach ($toastVariants as $variant)
                <x-ui.button variant="outline" size="sm" hidden data-sg-toast="{{ $variant }}" data-title="{{ $toastTitles[$variant] }}" data-description="{{ __('ds_styleguide.s.text') }}">{{ __('ds_styleguide.variants.'.$variant) }}</x-ui.button>
            @endforeach
        </div>
        <p class="sg-meta"><code class="sg-code">&lt;x-ui.toaster&gt;</code></p>
        <div class="sg-toast-static">
            @foreach ($toastVariants as $variant)
                <x-ui.toast :variant="$variant" :title="$toastTitles[$variant]" :description="__('ds_styleguide.s.text')" :duration="0" />
            @endforeach
        </div>
    </x-ui.styleguide.specimen>

    {{-- Sınır durumları: uzun içerik, iç içe katman, uzun sözcük, uzun bildirim, uyarlanır çekmece --}}
    @php
        $edge = trans('ds_styleguide.overlays.edge');
        $longWord = __('ds_catalog.longwords.word');
    @endphp
    <x-ui.styleguide.specimen id="edge" :names="['dialog', 'sheet']" :title="__('ds_styleguide.groups.overlays.edge')" :description="__('ds_styleguide.notes.edge')">
        {{-- Uzun içerik: gövde kendi içinde kayar; ilk odak ad alanındadır (kapatma düğmesinde değil). --}}
        <x-ui.overlay-trigger for="sg-dialog-scroll" variant="outline">{{ $edge['dialog_scroll'] }}</x-ui.overlay-trigger>
        <x-ui.dialog id="sg-dialog-scroll" :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')">
            <x-ui.field for="sg-dialog-scroll-name" :label="__('ds_styleguide.s.field_name')">
                <x-ui.input id="sg-dialog-scroll-name" name="dialog-scroll-name" autocomplete="off" />
            </x-ui.field>
            <x-ui.list variant="divided">
                @foreach (array_merge($topics, $topics, $topics) as $topic)
                    <x-ui.list.item :title="$topic['title']" :description="$topic['text']" />
                @endforeach
            </x-ui.list>
            <x-slot:footer>
                <form method="dialog" class="sg-row">
                    <x-ui.button type="submit">{{ __('ds.close') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.dialog>

        {{-- İç içe: ikinci pencere ilkinin üstünde açılır; toast ve odak en üstteki pencerededir. --}}
        <x-ui.overlay-trigger for="sg-dialog-outer" variant="outline">{{ $edge['nested'] }}</x-ui.overlay-trigger>
        <x-ui.dialog id="sg-dialog-outer" size="lg" :title="$edge['nested']" :description="__('ds_styleguide.s.text')">
            <x-ui.overlay-trigger for="sg-dialog-inner" variant="outline">{{ $edge['nested_inner'] }}</x-ui.overlay-trigger>
        </x-ui.dialog>
        <x-ui.dialog id="sg-dialog-inner" size="sm" :title="$edge['nested_inner_title']" :description="__('ds_styleguide.s.text')">
            <x-slot:footer>
                <form method="dialog" class="sg-row">
                    <x-ui.button type="submit">{{ __('ds.close') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.dialog>

        {{-- Uzun sözcük: başlık ve açıklama kapatma düğmesinin altına girmez, panel dışına taşmaz. --}}
        <x-ui.overlay-trigger for="sg-dialog-word" variant="outline">{{ $edge['dialog_word'] }}</x-ui.overlay-trigger>
        <x-ui.dialog id="sg-dialog-word" size="sm" :title="$longWord" :description="$longWord" />

        {{-- Uyarlanır çekmece: telefonda alttan, geniş ekranda sağdan. --}}
        <x-ui.overlay-trigger for="sg-sheet-adaptive" variant="outline">{{ $edge['sheet_adaptive'] }}</x-ui.overlay-trigger>
        <x-ui.sheet id="sg-sheet-adaptive" side="right" adaptive :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.text')">
            <x-slot:footer>
                <form method="dialog" class="sg-row">
                    <x-ui.button type="submit">{{ __('ds.close') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.sheet>

        {{-- Uzun bildirimler: kalıcı (uyarı/hata) toast kırpılmaz. --}}
        <x-ui.button variant="outline" hidden data-sg-toast="warning" data-title="{{ $edge['toast_long'] }}" data-description="{{ $edge['toast_long_text'] }}">{{ $edge['toast_long'] }}</x-ui.button>
        <x-ui.button variant="outline" hidden data-sg-toast="destructive" data-title="{{ $edge['toast_word'] }}" data-description="{{ $longWord }}">{{ $edge['toast_word'] }}</x-ui.button>
        <div class="sg-toast-static">
            <x-ui.toast variant="warning" :title="$edge['toast_long']" :description="$edge['toast_long_text']" :duration="0" />
        </div>
    </x-ui.styleguide.specimen>

    {{-- Komut paleti --}}
    <x-ui.styleguide.specimen id="palette" :names="['command-palette', 'command-group', 'command-item']" :title="__('ds_styleguide.groups.overlays.palette')" :description="__('ds_styleguide.notes.palette')">
        <x-ui.command-palette :action="route('design-system.show', ['page' => 'overlays', ...$langQuery])">
            <x-ui.command-group :heading="__('ds_styleguide.overlays.palette_group')">
                @foreach ($pages as $slug => $titleKey)
                    <x-ui.command-item :href="route('design-system.show', ['page' => $slug, ...$langQuery])" icon="document-text">{{ __($titleKey) }}</x-ui.command-item>
                @endforeach
            </x-ui.command-group>
        </x-ui.command-palette>
    </x-ui.styleguide.specimen>
@endsection
