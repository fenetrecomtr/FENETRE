{{--
    Ödeme formu (JavaScript'siz tam çalışır). Tek <x-ui.form>: plan ve dönem seçimi, fatura bilgisi, kupon ve bot koruması; koşul onayı ile
    düğmeler özet kartındadır ve `form` niteliğiyle bu forma bağlıdır.
    Fiyat hiçbir zaman istemciden gelmez: özet bloğu ve sipariş tutarı sunucuda hesaplanır. "Özeti Güncelle" sunucuda yeniden hesaplar (JS'siz); betik varken seçim değişince
    parçalar `summary` ucundan kendiliğinden yenilenir (bkz. site-checkout.js).

    Veri: $form (`CheckoutForm`), $token (akış belirteci), $renderedAt (şifreli zaman damgası), $captcha, $terms/$privacy (`ResolvedLink`|null),
          $summary/$blocker/$couponProblem (özet bloğu verisi), $offerLinks (`pricing`/`contact` bağlantıları),
          $crumbs (ekmek kırıntısı), $errors.
--}}
@extends('billing.layouts.app')

@php
    /** Hata özetinde alanına bağlanan anahtarlar (sayfa sırasıyla): anahtar -> denetim kimliği. */
    $linkable = [
        'plan' => 'checkout-plan', 'currency' => 'checkout-currency', 'period' => 'checkout-period',
        'name' => 'checkout-name', 'email' => 'checkout-email', 'country' => 'checkout-country', 'tax_id' => 'checkout-tax-id',
        'tax_office' => 'checkout-tax-office', 'address' => 'checkout-address', 'city' => 'checkout-city',
        'postal_code' => 'checkout-postal-code', 'coupon' => 'checkout-coupon', 'accept_terms' => 'checkout-accept-terms',
    ];
    $locale = $form->locale;
@endphp

@section('heading')
    <x-ui.page-header :title="__('site_checkout.page.checkout.title')" :description="__('site_checkout.page.checkout.description')" :breadcrumbs="$crumbs" />
@endsection

@section('body')
    @if (! $form->hasOffer())
        <x-ui.empty-state variant="card" icon="shopping-cart" as="h2" :title="__('site_checkout.empty.title')" :description="__('site_checkout.empty.description')">
            @if ($offerLinks['pricing'] || $offerLinks['contact'])
                <x-slot:actions>
                    @if ($offerLinks['pricing'])
                        <x-ui.button :href="$offerLinks['pricing']" icon="tag">{{ __('site_checkout.empty.pricing') }}</x-ui.button>
                    @endif
                    @if ($offerLinks['contact'])
                        <x-ui.button :href="$offerLinks['contact']" variant="outline" icon="envelope">{{ __('site_checkout.empty.contact') }}</x-ui.button>
                    @endif
                </x-slot:actions>
            @endif
        </x-ui.empty-state>

        @include('billing.checkout.partials.help')
    @else
        <div class="ui-split" data-checkout>
            <x-ui.form id="checkout-form" :action="route('billing.checkout.store')" data-checkout-form :data-summary-url="route('billing.checkout.summary')" class="ui-split-main">
                <input type="hidden" name="lang" value="{{ $locale }}">
                <input type="hidden" name="checkout_token" value="{{ $token }}">
                <input type="hidden" name="rendered_at" value="{{ $renderedAt }}">

                <x-ui.error-summary :errors="$errors" :fields="$linkable" :title="__('site_checkout.errors.summary_title')" data-checkout-errors />

                @if ($captcha['closed'])
                    <x-ui.alert variant="warning">{{ __('site_checkout.security.closed') }}</x-ui.alert>
                @endif

                {{-- 1. Plan, ek modüller, dönem ve para birimi --}}
                <x-ui.card as="section" aria-labelledby="checkout-plan-title">
                    <x-ui.card.header>
                        <x-ui.card.title as="h2" id="checkout-plan-title">{{ __('site_checkout.sections.plan') }}</x-ui.card.title>
                        <x-ui.card.description>{{ __('site_checkout.sections.plan_description') }}</x-ui.card.description>
                    </x-ui.card.header>
                    <x-ui.card.content class="ui-stack">
                        <x-ui.field fieldset for="checkout-plan" :label="__('billing_checkout.fields.plan')" :error="$errors->first('plan')" required>
                            <x-ui.choice-group id="checkout-plan" data-checkout-plan>
                                @foreach ($form->plans as $plan)
                                    <x-ui.radio name="plan" :value="$plan->code" :label="$plan->name" :description="$plan->description" :checked="$plan->is($form->plan)" required />
                                @endforeach
                            </x-ui.choice-group>
                        </x-ui.field>

                        <div data-checkout-part="modules">@include('billing.checkout.partials.modules')</div>

                        <div class="ui-form-grid">
                            <div data-checkout-part="currency">@include('billing.checkout.partials.currency')</div>
                            <div data-checkout-part="periods">@include('billing.checkout.partials.periods')</div>
                        </div>
                    </x-ui.card.content>
                </x-ui.card>

                {{-- 2. Fatura bilgileri: bireysel/kurumsal, alıcı, ülke, vergi numarası ve adres --}}
                <x-ui.card as="section" aria-labelledby="checkout-invoice-title">
                    <x-ui.card.header>
                        <x-ui.card.title as="h2" id="checkout-invoice-title">{{ __('site_checkout.sections.invoice') }}</x-ui.card.title>
                        <x-ui.card.description>{{ __('site_checkout.sections.invoice_description') }}</x-ui.card.description>
                    </x-ui.card.header>
                    <x-ui.card.content class="ui-stack">
                        <x-ui.field fieldset for="checkout-kind" :label="__('site_checkout.fields.invoice_type')" required>
                            <x-ui.choice-group id="checkout-kind" layout="row" data-checkout-kind>
                                <x-ui.radio name="invoice_type" value="individual" :label="__('site_checkout.kinds.individual')" :checked="! $form->kind->usesTaxId()" required />
                                <x-ui.radio name="invoice_type" value="corporate" :label="__('site_checkout.kinds.corporate')" :checked="$form->kind->usesTaxId()" required />
                            </x-ui.choice-group>
                        </x-ui.field>

                        <div class="ui-form-grid">
                            <x-ui.field for="checkout-name" :label="__('billing_checkout.fields.name')" :error="$errors->first('name')" required>
                                <x-ui.input id="checkout-name" name="name" :value="$form->values['name']" maxlength="190" autocomplete="name" required />
                            </x-ui.field>
                            <x-ui.field for="checkout-email" :label="__('billing_checkout.fields.email')" :help="__('site_checkout.help.email')" :error="$errors->first('email')" required>
                                <x-ui.input id="checkout-email" name="email" type="email" :value="$form->values['email']" maxlength="190" autocomplete="email" inputmode="email" required />
                            </x-ui.field>
                        </div>

                        <x-ui.field for="checkout-country" :label="__('billing_checkout.fields.country')" :error="$errors->first('country')" required>
                            <x-ui.select id="checkout-country" name="country" autocomplete="country" required>
                                @foreach ($form->countries as $code => $name)
                                    <option value="{{ $code }}" @selected($code === $form->country)>{{ $name }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>

                        {{-- Vergi numarası ve dairesi yalnız kurumsal faturada kullanılır; bireyselde betik bloğu gizler, sunucu değerleri yok sayar. --}}
                        <div class="ui-form-grid" data-checkout-tax @if (! $form->kind->usesTaxId()) hidden @endif>
                            <x-ui.field for="checkout-tax-id" :label="__('billing_checkout.fields.tax_id')" :help="__('site_checkout.help.tax_id')" :error="$errors->first('tax_id')" optional>
                                <x-ui.input id="checkout-tax-id" name="tax_id" :value="$form->values['tax_id']" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" />
                            </x-ui.field>
                            <x-ui.field for="checkout-tax-office" :label="__('billing_checkout.fields.tax_office')" :error="$errors->first('tax_office')" optional>
                                <x-ui.input id="checkout-tax-office" name="tax_office" :value="$form->values['tax_office']" maxlength="120" autocomplete="off" />
                            </x-ui.field>
                        </div>

                        <x-ui.field for="checkout-address" :label="__('billing_checkout.fields.address')" :error="$errors->first('address')" required>
                            <x-ui.textarea id="checkout-address" name="address" rows="2" maxlength="300" autocomplete="street-address" required>{{ $form->values['address'] }}</x-ui.textarea>
                        </x-ui.field>

                        <div class="ui-form-grid">
                            <x-ui.field for="checkout-city" :label="__('billing_checkout.fields.city')" :error="$errors->first('city')" optional>
                                <x-ui.input id="checkout-city" name="city" :value="$form->values['city']" maxlength="120" autocomplete="address-level2" />
                            </x-ui.field>
                            <x-ui.field for="checkout-postal-code" :label="__('billing_checkout.fields.postal_code')" :error="$errors->first('postal_code')" optional>
                                <x-ui.input id="checkout-postal-code" name="postal_code" :value="$form->values['postal_code']" maxlength="20" autocomplete="postal-code" />
                            </x-ui.field>
                        </div>
                    </x-ui.card.content>
                </x-ui.card>

                {{-- 3. Kupon: özette uygulanır; geçersiz kupon siparişi engellemez, yalnız indirim uygulanmaz. --}}
                <x-ui.card as="section" aria-labelledby="checkout-coupon-title">
                    <x-ui.card.header>
                        <x-ui.card.title as="h2" id="checkout-coupon-title">{{ __('site_checkout.sections.coupon') }}</x-ui.card.title>
                    </x-ui.card.header>
                    <x-ui.card.content>
                        <div class="ui-inline-form">
                            <x-ui.field for="checkout-coupon" :label="__('billing_checkout.fields.coupon')" :error="$errors->first('coupon')" optional>
                                <x-ui.input id="checkout-coupon" name="coupon" :value="$form->values['coupon']" maxlength="64" autocomplete="off" autocapitalize="characters" spellcheck="false" />
                            </x-ui.field>
                            <x-ui.button type="submit" name="action" value="preview" variant="outline" icon="ticket" formnovalidate data-checkout-apply>{{ __('site_checkout.actions.apply_coupon') }}</x-ui.button>
                        </div>
                    </x-ui.card.content>
                </x-ui.card>

                {{-- 4. Bot koruması (koşul onayı ödeme düğmesinin hemen önünde, özet kartındadır). --}}
                @if ($captcha['siteKey'] && ! $captcha['closed'])
                    <x-ui.captcha :site-key="$captcha['siteKey']" :script-url="$captcha['scriptUrl']" :noscript="__('site_checkout.security.captcha_noscript')" />
                @endif

                <x-ui.honeypot :name="\App\Site\Forms\FormToken::HONEYPOT" :label="__('site_checkout.security.trap')" />
            </x-ui.form>

            {{-- Özet kartı: formun yanında (geniş ekran) ya da altında; düğmeleri `form` niteliğiyle formu gönderir. --}}
            <aside class="ui-split-aside" data-sticky aria-labelledby="checkout-summary-title">
                <x-ui.card>
                    <x-ui.card.header>
                        <x-ui.card.title as="h2" id="checkout-summary-title">{{ __('site_checkout.sections.summary') }}</x-ui.card.title>
                    </x-ui.card.header>
                    <x-ui.card.content class="ui-stack">
                        <div class="ui-stack ui-busy-region" data-checkout-part="summary" aria-live="polite">
                            @include('billing.checkout.partials.summary')
                        </div>

                        {{-- Betik özeti yenileyemezse açılır; yenilenen parçanın dışındadır ki iletisi kaybolmasın (bkz. site-checkout.js). --}}
                        <div role="alert" tabindex="-1" data-checkout-stale>
                            <div data-checkout-stale-body hidden>
                                <x-ui.alert variant="warning" role="presentation">{{ __('site_checkout.summary.stale') }}</x-ui.alert>
                                <x-ui.button type="submit" name="action" value="preview" form="checkout-form" variant="outline" full icon="arrow-path" formnovalidate data-checkout-retry>{{ __('site_checkout.actions.update_summary') }}</x-ui.button>
                            </div>
                        </div>

                        {{-- Koşul onayı: ödeme düğmesinden önce ve yanında; `form` niteliğiyle ödeme formuna bağlıdır, yenilenen parçaların dışındadır. --}}
                        <x-ui.consent
                            id="checkout-accept-terms"
                            form="checkout-form"
                            name="accept_terms"
                            :checked="old('accept_terms') !== null"
                            :error="$errors->first('accept_terms')"
                            error-id="checkout-accept-terms-error"
                        >
                            @if ($terms || $privacy)
                                {{-- Çeviri metnine gömülen bağlantılar da ortak `x-ui.link` bileşeninden (güvenli adres + dış bağlantı notu) basılır. --}}
                                @php
                                    $consentLink = fn ($page, string $label): string => $page
                                        ? \Illuminate\Support\Facades\Blade::render('<x-ui.link :href="$href" external>{{ $label }}</x-ui.link>', ['href' => $page->href, 'label' => $label])
                                        : e($label);
                                @endphp
                                {!! __('site_checkout.consent.label', [
                                    'terms' => $consentLink($terms, __('site_checkout.consent.terms')),
                                    'privacy' => $consentLink($privacy, __('site_checkout.consent.privacy')),
                                ]) !!}
                            @else
                                {{ __('site_checkout.consent.plain') }}
                            @endif
                        </x-ui.consent>

                        <div data-checkout-part="actions">@include('billing.checkout.partials.actions')</div>
                    </x-ui.card.content>
                </x-ui.card>
            </aside>
        </div>
    @endif
@endsection
