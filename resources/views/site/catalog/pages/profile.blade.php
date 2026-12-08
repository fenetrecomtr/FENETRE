{{--
    Plan ve modül profil sayfası. Giriş (hero) bloğuyla başlayan profilde hero sayfanın tepesinde tek H1'i basar; yoksa sayfa
    başlığı basılır (tek kısa açıklama: özet, o yoksa slogan). Ardından özellikler/dahil modüller/planlar solda; fiyatı olan
    plan ve modülde fiyat kartı sağda (geniş ekranda yapışkan). Fiyatı yazılmayan (teklif usulü) modülde kart yoktur: durum
    ve çağrı başlıktadır. Sonra profilin kalan blok akışı; sayfa sonunda blok akışında çağrı bandı yoksa tek çağrı basılır.

    Veri: $assets, $selection, $showControls, $action, $note, $annualPercent, $annual (yalnız modülde AnnualSaving|null), $subject (plan|module), $eyebrow, $headline, $tagline, $summary,
          $features, $plan (PlanOffer|null), $module (ModuleOffer|null), $plans (modülü içeren planlar), $cta, $hasEntryBlock,
          $entry (çizilmiş giriş bloğu|null), $lead (giriş bloğunda alt başlık yoksa özet|null), $body, $crumbs.
--}}
@extends('site.layouts.app')

@section('content')
    {!! $assets !!}

    @php
        // Fiyat, seçici ve vergi notu yalnız fiyatlı plan ya da fiyat satırı olan modül için gösterilir; teklif üzerine modülde gösterilmez.
        $pricesShown = $plan !== null || $module->status === \App\Site\Catalog\Data\ModuleOffer::PRICED;
        $status = $pricesShown ? null : __('site_catalog.module.status.'.$module->status);
        $hasMain = $lead !== null || $features !== [] || ($plan && $plan->modules !== []) || ($module && $plans !== []);
        $closesWithCta = str_contains($entry.$body, 'data-section="cta-band"');
    @endphp

    @if ($hasEntryBlock)
        @include('site.content.partials.entry-crumbs')

        {!! $entry !!}

        @if ($status !== null)
            <div class="ui-container">
                <x-ui.text variant="small" tone="muted">{{ $status }}</x-ui.text>
            </div>
        @endif
    @else
        <x-ui.page-header :title="$headline" :description="$summary ?? $tagline" :eyebrow="$eyebrow" :breadcrumbs="$crumbs">
            @if ($status !== null)
                <x-slot:meta>{{ $status }}</x-slot:meta>
            @endif
            <x-slot:actions>
                <x-ui.button :href="$cta->href">{{ $cta->label }}</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    @endif

    @if ($hasMain || $pricesShown)
        {{-- Giriş bloklu profilde bölge adı hero'dadır; aynı adla ikinci bir bölge işareti açılmaz. --}}
        <{{ $hasEntryBlock ? 'div' : 'section' }} class="ui-page-body" @unless ($hasEntryBlock) aria-label="{{ $headline }}" @endunless>
            <div @class(['ui-split' => $pricesShown])>
                <div @class(['ui-split-main' => $pricesShown, 'ui-stack'])>
                    @if ($lead !== null)
                        <x-ui.text variant="lead">{{ $lead }}</x-ui.text>
                    @endif

                    @if ($features !== [])
                        <section class="ui-stack" data-gap="sm">
                            <x-ui.heading level="2">{{ __('site_catalog.profile.features') }}</x-ui.heading>
                            <ul class="ui-stack">
                                @foreach ($features as $feature)
                                    <x-ui.icon-line as="li" icon="check-circle" tone="success">
                                        <x-ui.heading level="3" size="base">{{ $feature['title'] }}</x-ui.heading>
                                        @if ($feature['text'] !== '')
                                            <x-ui.text variant="small" tone="muted">{{ $feature['text'] }}</x-ui.text>
                                        @endif
                                    </x-ui.icon-line>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if ($plan && $plan->modules !== [])
                        <section class="ui-stack" data-gap="sm">
                            <x-ui.heading level="2">{{ __('site_catalog.plan.includes') }}</x-ui.heading>
                            @include('site.catalog.partials.plan-includes', ['modules' => $plan->modules, 'limit' => null])
                        </section>
                    @endif

                    @if ($module && $plans !== [])
                        <section class="ui-stack" data-gap="sm">
                            <x-ui.heading level="2">{{ __('site_catalog.module.included_in') }}</x-ui.heading>
                            <x-ui.list variant="boxed">
                                @foreach ($plans as $including)
                                    <x-ui.list.item :title="$including->name" :description="$including->description" :href="$including->profileHref ?? $including->cta->href" :meta="$including->price ? trim($including->price.' '.$including->period) : null" />
                                @endforeach
                            </x-ui.list>
                        </section>
                    @endif
                </div>

                @if ($pricesShown)
                    <aside class="ui-split-aside" data-sticky aria-label="{{ __('site_catalog.profile.summary_label') }}">
                        <x-ui.card>
                            <x-ui.card.header>
                                <x-ui.card.title as="h2">{{ __('site_catalog.profile.summary_label') }}</x-ui.card.title>
                            </x-ui.card.header>

                            <x-ui.card.content class="ui-stack" data-gap="sm">
                                @if ($plan)
                                    <x-ui.price :amount="$plan->isPriced() ? $plan->price : null" :period="$plan->period" :ask="__('site_catalog.price.on_request')" :note="$plan->priceNote($locale)" />
                                @else
                                    {{-- Fiyat yalnız satın alınabilen ve bu seçimde fiyatı olan modülde yazılır; "yalnız teklif" modülde tutar gösterilmez. --}}
                                    <x-ui.price :amount="$module->price" :period="$module->period" :ask="__('site_catalog.price.on_request')" :note="implode(' · ', array_filter([__('site_catalog.module.status.'.$module->status), $annual?->note]))" />
                                @endif

                                @if ($showControls)
                                    @include('site.catalog.partials.controls')
                                @endif
                            </x-ui.card.content>
                        </x-ui.card>

                        @include('site.catalog.partials.note', ['note' => $note])
                    </aside>
                @endif
            </div>
        </{{ $hasEntryBlock ? 'div' : 'section' }}>
    @endif

    {!! $body !!}

    @unless ($closesWithCta)
        <div class="ui-container ui-band">
            <div class="ui-actions">
                <x-ui.button :href="$cta->href">{{ $cta->label }}</x-ui.button>
            </div>
        </div>
    @endunless
@endsection
