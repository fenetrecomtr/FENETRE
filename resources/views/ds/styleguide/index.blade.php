{{-- Stil rehberi giriş sayfası: ilkeler ve sayfa dizini. --}}
@extends('ds.styleguide.shell')

@section('title', __('ds_styleguide.title'))

@section('page')
    <div class="sg-intro">
        <x-ui.page-header
            :title="__('ds_styleguide.title')"
            :description="__('ds_styleguide.intro')"
            :eyebrow="__('ds_styleguide.subtitle')"
        />

        <x-ui.callout variant="info" :title="__('ds_styleguide.dev_notice_title')">
            {{ __('ds_styleguide.dev_notice') }}
        </x-ui.callout>

        <section class="sg-specimen" aria-labelledby="principles-title">
            <x-ui.heading level="2" size="lg" id="principles-title">{{ __('ds_styleguide.principles_title') }}</x-ui.heading>
            <x-ui.description-list variant="divided">
                @foreach (trans('ds_styleguide.principles') as $principle)
                    <x-ui.description-list.item :term="$principle['title']">{{ $principle['text'] }}</x-ui.description-list.item>
                @endforeach
            </x-ui.description-list>
        </section>

        <section class="sg-specimen" aria-labelledby="pages-title">
            <x-ui.heading level="2" size="lg" id="pages-title">{{ __('ds_styleguide.pages_title') }}</x-ui.heading>
            <ul class="sg-card-grid">
                @foreach ($pages as $slug => $titleKey)
                    <li>
                        <x-ui.card variant="default" class="sg-fill" :href="route('design-system.show', ['page' => $slug, ...$langQuery])" interactive>
                            <x-ui.card.header>
                                <x-ui.card.title as="h3">{{ __($titleKey) }}</x-ui.card.title>
                                <x-ui.card.description>{{ __('ds_styleguide.leads.'.$slug) }}</x-ui.card.description>
                            </x-ui.card.header>
                        </x-ui.card>
                    </li>
                @endforeach
                @foreach (['components' => 'ds_catalog.components', 'guidelines' => 'ds_catalog.guidelines'] as $slug => $key)
                    <li>
                        <x-ui.card variant="default" class="sg-fill" :href="route('design-system.'.$slug, $langQuery)" interactive>
                            <x-ui.card.header>
                                <x-ui.card.title as="h3">{{ __($key.'.title') }}</x-ui.card.title>
                                <x-ui.card.description>{{ __($key.'.lead') }}</x-ui.card.description>
                            </x-ui.card.header>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
