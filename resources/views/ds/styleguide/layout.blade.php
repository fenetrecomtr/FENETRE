{{-- Yerleşim ilkelleri kataloğu: kap, sayfa gövdesi, okuma ölçüsü, yığın, eylem satırı, form düzeni ve yardımcıları, ana + yan sütun, yazı bilgisi. --}}
@extends('ds.styleguide.shell')

@section('title', __('ds_styleguide.pages.layout').' · '.__('ds_styleguide.title'))

@php
    $topics = trans('ds_styleguide.s.topics');
    $people = trans('ds_styleguide.s.people');
    $demo = trans('ds_styleguide.layout_demo');
    // Sabit tarih: örnek çıktı her açılışta aynıdır.
    $published = \Carbon\CarbonImmutable::create(2026, 3, 14, 9, 30);
    // Özet satırı örnek tutarları etkin dilin sayı biçiminde; eksi değer gerçek eksi işaretiyle (U+2212; kısa çizgi değil) yazılır.
    $amount = fn (int $value): string => \Illuminate\Support\Number::format(abs($value), 2, locale: app()->getLocale());
    $amountLine = fn (int $value): string => ($value < 0 ? "\u{2212}" : '').$amount($value);
@endphp

@section('page')
    {{-- Kap, sayfa gövdesi ve okuma ölçüsü --}}
    <x-ui.styleguide.specimen id="page" :title="__('ds_styleguide.groups.layout.page')" :description="__('ds_styleguide.notes.layout_page')" layout="stack" :classes="['.ui-container', '.ui-page-body', 'data-width: reading | narrow', '.ui-measure']">
        <div class="ui-container sg-layout-frame"><span class="sg-layout-tile">{{ $demo['container'] }}</span></div>
        <div class="ui-container sg-layout-frame" data-width="reading"><span class="sg-layout-tile">{{ $demo['container_reading'] }}</span></div>
        <div class="ui-container sg-layout-frame" data-width="narrow"><span class="sg-layout-tile">{{ $demo['container_narrow'] }}</span></div>
        <div class="ui-page-body sg-layout-frame">
            <span class="sg-layout-tile">{{ $demo['page_body'] }}</span>
            <span class="sg-layout-tile">{{ $demo['page_body'] }}</span>
        </div>
        <div class="ui-measure sg-layout-frame">
            <x-ui.text>{{ __('ds_styleguide.s.text') }}</x-ui.text>
            <x-ui.text>{{ __('ds_styleguide.s.text') }}</x-ui.text>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Yığın ve eylem satırı --}}
    <x-ui.styleguide.specimen id="stack" :title="__('ds_styleguide.groups.layout.stack')" :description="__('ds_styleguide.notes.layout_stack')" layout="grid" :classes="['.ui-stack', 'data-gap: xs | sm | lg', '.ui-actions']">
        @foreach (['xs', 'sm', null, 'lg'] as $gap)
            <div class="ui-stack sg-layout-frame" @if ($gap) data-gap="{{ $gap }}" @endif>
                <span class="sg-layout-tile">{{ $gap ?? $demo['gap_default'] }}</span>
                <span class="sg-layout-tile">{{ $gap ?? $demo['gap_default'] }}</span>
                <span class="sg-layout-tile">{{ $gap ?? $demo['gap_default'] }}</span>
            </div>
        @endforeach
        <div class="ui-actions sg-span-all">
            <x-ui.button>{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.button variant="outline">{{ __('ds.cancel') }}</x-ui.button>
            <x-ui.button variant="ghost">{{ __('ds_styleguide.s.action_continue') }}</x-ui.button>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Form düzeni --}}
    <x-ui.styleguide.specimen id="form" :names="['form']" :title="__('ds_styleguide.groups.layout.form')" :description="__('ds_styleguide.notes.layout_form')" layout="stack" :classes="['.ui-form', '.ui-form-grid', 'data-span=full', '.ui-inline-form']">
        <x-ui.form method="get" action="#form">
            <div class="ui-form-grid">
                <x-ui.field for="sg-form-name" :label="__('ds_styleguide.s.field_name')">
                    <x-ui.input id="sg-form-name" name="name" autocomplete="off" />
                </x-ui.field>
                <x-ui.field for="sg-form-email" :label="__('ds_styleguide.s.field_email')" :help="__('ds_styleguide.s.help')">
                    <x-ui.input id="sg-form-email" name="email" type="email" autocomplete="off" />
                </x-ui.field>
                <x-ui.field for="sg-form-note" :label="__('ds_styleguide.s.field_note')" data-span="full">
                    <x-ui.textarea id="sg-form-note" name="note" rows="2" />
                </x-ui.field>
            </div>
            <div class="ui-actions">
                <x-ui.button type="submit">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            </div>
        </x-ui.form>
        <x-ui.form method="get" layout="inline" action="#form">
            <x-ui.field for="sg-form-coupon" :label="__('ds_styleguide.s.field_plan')">
                <x-ui.input id="sg-form-coupon" name="coupon" autocomplete="off" />
            </x-ui.field>
            <x-ui.button type="submit" variant="outline">{{ __('ds_styleguide.s.action_add') }}</x-ui.button>
        </x-ui.form>
    </x-ui.styleguide.specimen>

    {{-- Form yardımcıları: hata satırı, rıza, bal tuzağı, bot koruması --}}
    <x-ui.styleguide.specimen id="helpers" :names="['field-error', 'consent', 'honeypot']" :title="__('ds_styleguide.groups.layout.helpers')" :description="__('ds_styleguide.notes.layout_helpers')" layout="stack">
        <x-ui.field-error>{{ __('ds_styleguide.s.error') }}</x-ui.field-error>
        <x-ui.consent id="sg-consent-ok">{{ $demo['consent'] }}</x-ui.consent>
        <x-ui.consent id="sg-consent-error" :error="__('ds_styleguide.s.error')" error-id="sg-consent-error-text">{{ $demo['consent'] }}</x-ui.consent>
        {{-- Bal tuzağı insana görünmez (yalnız işaretlemede bulunur). Bot koruması (`x-ui.captcha`) üçüncü taraf betik yüklediğinden rehberde
             çalıştırılmaz; yalnız kapsayıcısının (`ui-captcha`) JS'siz görünümü (açıklama) gösterilir. --}}
        <x-ui.honeypot name="sg-trap" :label="$demo['honeypot_label']" />
        <div class="ui-captcha">
            <x-ui.alert variant="info">{{ $demo['captcha_noscript'] }}</x-ui.alert>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Ana + yan sütun --}}
    <x-ui.styleguide.specimen id="split" :title="__('ds_styleguide.groups.layout.split')" :description="__('ds_styleguide.notes.layout_split')" layout="stack" :classes="['.ui-split', '.ui-split-main', '.ui-split-aside', 'data-aside: sm', 'data-aside-first', 'data-stretch', 'data-sticky']">
        <div class="ui-split">
            <div class="ui-split-main sg-layout-frame"><span class="sg-layout-tile">{{ $demo['main'] }}</span></div>
            <div class="ui-split-aside sg-layout-frame"><span class="sg-layout-tile">{{ $demo['aside'] }}</span></div>
        </div>
        <div class="ui-split" data-aside="sm" data-aside-first>
            <div class="ui-split-main sg-layout-frame"><span class="sg-layout-tile">{{ $demo['main'] }}</span></div>
            <div class="ui-split-aside sg-layout-frame"><span class="sg-layout-tile">{{ $demo['aside_first'] }}</span></div>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Marka, yazar, adres ve iletişim --}}
    <x-ui.styleguide.specimen id="patterns" :names="['summary-row']" :classes="['.ui-cover', '.ui-ref', '.ui-key', '.ui-strong', '.ui-title-link', '.ui-reading', '.ui-summary-row', '.ui-band', '.ui-contact-layout', '.ui-busy-region']" :title="__('ds_styleguide.groups.layout.patterns')" :description="__('ds_styleguide.notes.layout_patterns')" layout="stack">
        <figure class="ui-cover sg-demo-cover"><img src="{{ route('design-system.media', ['name' => 'dashboard']) }}" alt="" width="960" height="640" loading="lazy"></figure>
        <p><code class="ui-ref">7F3A-91C2</code></p>
        <p class="ui-key" translate="no">XXXX-XXXX-XXXX-1A2B</p>
        <p class="ui-strong">{{ $people[0] }}</p>
        <p><x-ui.link variant="plain" class="ui-title-link" href="#patterns">{{ __('ds_styleguide.s.title') }}</x-ui.link></p>
        <div class="ui-reading ui-stack" data-gap="xs">
            <x-ui.summary-row :label="__('ds_styleguide.s.field_plan')" :value="$amountLine(100)" />
            <x-ui.summary-row tone="success" :label="__('ds_styleguide.s.caption')" :value="$amountLine(-10)" />
            <x-ui.summary-row emphasis :label="__('ds_styleguide.s.title')" :value="$amountLine(90)" />
        </div>
        <div class="ui-band" data-tone="muted"><div class="ui-container"><p>{{ __('ds_styleguide.s.text') }}</p></div></div>
        <div class="ui-contact-layout ui-split">
            <div class="ui-split-main"><p>{{ __('ds_styleguide.s.lead') }}</p></div>
        </div>
        <div class="ui-busy-region" aria-busy="true"><p>{{ __('ds_styleguide.s.text') }}</p></div>
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="cells" :names="['cell-grid', 'cell-grid.cell']" :title="__('ds_styleguide.groups.layout.cells')" :description="__('ds_styleguide.notes.layout_cells')" layout="stack">
        <x-ui.cell-grid :columns="3">
            @foreach ($people as $person)
                <x-ui.cell-grid.cell>
                    <x-ui.heading level="3">{{ $person }}</x-ui.heading>
                    <x-ui.text>{{ __('ds_styleguide.s.text') }}</x-ui.text>
                </x-ui.cell-grid.cell>
            @endforeach
        </x-ui.cell-grid>
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="identity" :names="['brand', 'byline', 'address', 'contact-list', 'contact-list.item']" :title="__('ds_styleguide.groups.layout.identity')" :description="__('ds_styleguide.notes.layout_identity')" layout="stack">
        <x-ui.brand :name="__('ds_styleguide.title')" />
        <x-ui.byline :name="$people[0]" href="#identity" />
        <x-ui.byline :name="$people[1]" size="md">{{ $people[1] }}</x-ui.byline>
        <x-ui.address :value="$demo['address_value']" />
        <x-ui.contact-list>
            <x-ui.contact-list.item icon="phone" :label="$demo['phone']">+00 000 000 0000</x-ui.contact-list.item>
            <x-ui.contact-list.item icon="envelope" :label="__('ds_styleguide.s.field_email')">{{ __('ds_styleguide.s.placeholder_email') }}</x-ui.contact-list.item>
            <x-ui.contact-list.item icon="map-pin" :label="$demo['address_label']"><x-ui.address as="span" :value="$demo['address_value']" /></x-ui.contact-list.item>
        </x-ui.contact-list>
        <x-ui.contact-list variant="cards">
            <x-ui.contact-list.item icon="phone" :label="$demo['phone']">+00 000 000 0000</x-ui.contact-list.item>
            <x-ui.contact-list.item icon="envelope" :label="__('ds_styleguide.s.field_email')">{{ __('ds_styleguide.s.placeholder_email') }}</x-ui.contact-list.item>
        </x-ui.contact-list>
        <x-ui.contact-list variant="compact">
            <x-ui.contact-list.item icon="phone" :label="$demo['phone']">+00 000 000 0000</x-ui.contact-list.item>
            <x-ui.contact-list.item icon="envelope" :label="__('ds_styleguide.s.field_email')">{{ __('ds_styleguide.s.placeholder_email') }}</x-ui.contact-list.item>
        </x-ui.contact-list>
    </x-ui.styleguide.specimen>

    {{-- Bölüm başlığı --}}
    <x-ui.styleguide.specimen id="section-head" :names="['section-head']" :title="__('ds_styleguide.groups.layout.section-head')" :description="__('ds_styleguide.notes.layout_sectionhead')" layout="stack">
        <x-ui.section-head :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.lead')" level="3" id="sg-section-head">
            <x-slot:action><x-ui.button variant="outline" size="sm">{{ __('ds_styleguide.s.action_add') }}</x-ui.button></x-slot:action>
        </x-ui.section-head>
        <x-ui.section-head :title="__('ds_styleguide.s.title')" :description="__('ds_styleguide.s.lead')" level="3" size="lg" action-align="center">
            <x-slot:action><x-ui.button variant="outline" size="sm">{{ __('ds_styleguide.s.action_add') }}</x-ui.button></x-slot:action>
        </x-ui.section-head>
    </x-ui.styleguide.specimen>

    {{-- Yazı bilgisi --}}
    <x-ui.styleguide.specimen id="meta" :names="['post-meta']" :title="__('ds_styleguide.groups.layout.meta')" :description="__('ds_styleguide.notes.layout_meta')" layout="stack">
        <x-ui.post-meta :published="$published" :updated="$published->addDays(10)" :minutes="6">{{ $people[0] }}</x-ui.post-meta>
        <x-ui.post-meta size="sm" :published="$published" :minutes="4" />
    </x-ui.styleguide.specimen>
@endsection
