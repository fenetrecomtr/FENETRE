{{--
    Stil rehberi örnek bloğu: başlık, bileşen adları, açıklama, canlı sahne, manifestten özellik tabloları ve "Kodu Göster".
    Kod, canlı sahneyle aynı Blade kaynağıdır (`SpecimenLibrary`); özellik tabloları manifestten okunur, elle yazılmaz.
    Props: id          bağlantı/içindekiler hedefi (zorunlu; sayfanın `groups` çevirisindeki anahtarla aynıdır)
           title       blok başlığı (zorunlu)
           names       gösterilen bileşen adları: ['button', 'card.header']  (<x-ui.…> olarak yazılır)
           classes     bileşen olmayan stil örneklerinin sınıfları ve veri öznitelikleri
           description kısa açıklama
           layout      row (yan yana, sarmalı) | stack (alt alta) | grid (otomatik sütun)
           bleed       true ise sahne iç boşluksuz ve kenarlıksız tam genişliktir (header, section gibi bileşenler için)
--}}
@use('App\Support\DesignSystem\Catalog\ComponentFamilies')
@use('App\Support\DesignSystem\Catalog\SpecimenLibrary')
@use('App\Support\DesignSystem\ComponentManifest')
@use('App\Http\Controllers\DesignSystem\PreviewController')

@props([
    'id',
    'title',
    'names' => [],
    'classes' => [],
    'description' => null,
    'layout' => 'row',
    'bleed' => false,
])

@php
    $sourcePage = $__env->shared('sgPage');
    $code = $sourcePage === null ? null : app(SpecimenLibrary::class)->code($sourcePage, $id);
    $manifest = ComponentManifest::shared();
    $contracts = array_values(array_filter(array_map(fn (string $name) => $manifest->find('x-ui.'.$name), $names)));
    $linkQuery = request()->only('lang');
    // Bileşen sayfasında özellik tablosu üyenin kendi bölümünde durur; örnek bloğu onu ikinci kez basmaz.
    $showProps = ! $__env->shared('sgFamilyPage', false);
@endphp

<section id="{{ $id }}" class="sg-specimen" aria-labelledby="{{ $id }}-specimen-title">
    <header class="sg-specimen-head">
        <x-ui.heading level="2" size="lg" id="{{ $id }}-specimen-title">{{ $title }}</x-ui.heading>

        @if (count($names) > 0 || count($classes) > 0)
            <p class="sg-names">
                @foreach ($names as $name)
                    <a class="sg-code sg-name" href="{{ route('design-system.component', ['family' => ComponentFamilies::slug(ComponentFamilies::of('x-ui.'.$name)), ...$linkQuery]) }}">&lt;x-ui.{{ $name }}&gt;</a>
                @endforeach
                @foreach ($classes as $class)
                    <code class="sg-code">{{ $class }}</code>
                @endforeach
            </p>
        @endif
    </header>

    @if (filled($description))
        <x-ui.text tone="muted" class="sg-description">{{ $description }}</x-ui.text>
    @endif

    @if ($sourcePage === 'sections' && count($names) > 0)
        <nav class="sg-previews" aria-label="{{ __('ds_catalog.preview.previews') }}: {{ $title }}">
            <x-ui.link :href="route('design-system.preview', ['section' => $id, ...$linkQuery])" hit>{{ __('ds_catalog.preview.open') }}</x-ui.link>
            @foreach (PreviewController::WIDTHS as $width)
                <x-ui.link :href="route('design-system.preview', ['section' => $id, 'width' => $width, ...$linkQuery])" variant="muted" hit>{{ __('ds_catalog.preview.width', ['width' => $width]) }}</x-ui.link>
            @endforeach
        </nav>
    @endif

    <div {{ $attributes->merge(['class' => 'sg-stage', 'data-layout' => $layout, 'data-bleed' => $bleed ? 'true' : null]) }}>
        {{ $slot }}
    </div>

    @if ($showProps && count($contracts) > 0)
        <x-ui.collapsible class="sg-details">
            <x-slot:trigger>{{ __('ds_catalog.page.props_show') }}</x-slot:trigger>
            @foreach ($contracts as $contract)
                <x-ui.styleguide.props-table :contract="$contract" />
            @endforeach
        </x-ui.collapsible>
    @endif

    @if (filled($code))
        <x-ui.collapsible class="sg-details">
            <x-slot:trigger>{{ __('ds_catalog.page.code') }}</x-slot:trigger>
            <x-ui.code-block :code="$code" language="blade" />
        </x-ui.collapsible>
    @endif
</section>
