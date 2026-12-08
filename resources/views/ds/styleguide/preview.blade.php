{{--
    Section önizlemesi. Genişlik verilmezse section, katalog çerçevesi olmadan sitedeki gibi tam genişlikte basılır;
    `?width=` ile aynı sayfa o genişlikte bir çerçeve (iframe) içinde gösterilir.
--}}
@extends('ds.layouts.app', ['robots' => 'noindex, nofollow', 'bodyClass' => 'sg-body'])

@use('App\Http\Controllers\DesignSystem\PreviewController')

@section('title', $title.' · '.__('ds_catalog.preview.title'))

@section('content')
    @if ($width === null)
        <h1 class="ui-sr-only">{{ $title }}</h1>
        <div class="sg-preview" data-sg-preview="{{ $section }}">{!! $stage !!}</div>
    @else
        <div class="ui-page-body sg-preview-frame">
            <x-ui.page-header :title="$title" :description="__('ds_catalog.preview.lead')" :eyebrow="__('ds_catalog.preview.title')" />
            <nav class="sg-previews" aria-label="{{ __('ds_catalog.preview.previews') }}">
                <x-ui.link :href="route('design-system.show', ['page' => 'sections', ...$langQuery]).'#'.$section" hit>{{ __('ds_catalog.preview.back') }}</x-ui.link>
                <x-ui.link :href="route('design-system.preview', ['section' => $section, ...$langQuery])" hit>{{ __('ds_catalog.preview.open') }}</x-ui.link>
                @foreach (PreviewController::WIDTHS as $option)
                    <x-ui.link :href="route('design-system.preview', ['section' => $section, 'width' => $option, ...$langQuery])" :current="$option === $width" hit>{{ __('ds_catalog.preview.width', ['width' => $option]) }}</x-ui.link>
                @endforeach
            </nav>
            <div class="sg-frame-scroll" tabindex="0" role="region" aria-label="{{ __('ds_catalog.preview.frame', ['section' => $title, 'width' => $width]) }}">
                <iframe class="sg-frame" data-width="{{ $width }}" width="{{ $width }}" title="{{ __('ds_catalog.preview.frame', ['section' => $title, 'width' => $width]) }}" src="{{ route('design-system.preview', ['section' => $section, ...$langQuery]) }}"></iframe>
            </div>
        </div>
    @endif
@endsection

@push('head')
    @vite('resources/css/entries/ds-styleguide.css')
@endpush
