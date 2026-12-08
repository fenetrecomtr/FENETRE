{{--
    Profil: fatura bilgileri (unvan, vergi dairesi/no, adres, fatura e-postası). Değişiklik yalnız bundan sonra kesilecek
    belgeleri etkiler; fatura e-postası ya da vergi numarası değişince hesap sahibine bilgilendirme postası gider.
    Veri: $customer, $account, $profile (`BillingProfile`), $countries (kod => ad).
--}}
@extends('billing.portal.layout')

@section('account')
    @php
        $value = fn (string $field): mixed => old($field, $profile->{$field});
    @endphp

    <x-ui.page-header :title="__('site_customer_area.profile.title')" :description="__('site_customer_area.profile.intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        @include('billing.portal.partials.flash', ['errorFields' => collect(['language', 'billing_name', 'tax_office', 'tax_id', 'country_code', 'city', 'postal_code', 'address', 'invoice_email'])->mapWithKeys(fn (string $field): array => [$field => $field])->all()])

        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title as="h2">{{ __('site_customer_area.profile.account') }}</x-ui.card.title>
                <x-ui.card.description>{{ __('site_customer_area.profile.account_text') }}</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.content>
                <x-ui.description-list variant="divided" size="sm">
                    <x-ui.description-list.item :term="__('site_customer_area.profile.name')">{{ $customer->name }}</x-ui.description-list.item>
                    <x-ui.description-list.item :term="__('site_customer_area.profile.email')"><x-ui.literal>{{ $customer->email }}</x-ui.literal></x-ui.description-list.item>
                    @if ($profile->tax_id)
                        <x-ui.description-list.item :term="__('site_customer_area.profile.tax_status')">
                            <x-ui.badge size="sm" :variant="$profile->tax_id_status->value === 'valid' ? 'success' : 'secondary'">{{ $profile->tax_id_status->getLabel() }}</x-ui.badge>
                        </x-ui.description-list.item>
                    @endif
                </x-ui.description-list>
            </x-ui.card.content>
        </x-ui.card>

        <x-ui.card>
            <x-ui.card.header>
                <x-ui.card.title as="h2">{{ __('site_customer_area.profile.billing') }}</x-ui.card.title>
                <x-ui.card.description>{{ __('site_customer_area.profile.billing_text') }}</x-ui.card.description>
            </x-ui.card.header>
            <x-ui.card.content>
                <x-ui.form :action="$areaUrls->url('profile')" data-account-form>
                    <div class="ui-form-grid">
                        <x-ui.field for="language" :label="__('site_customer_area.fields.language')" :help="__('site_customer_area.profile.language_help')" :error="$errors->first('language')" data-span="full">
                            <x-ui.select id="language" name="language">
                                @foreach (config('locales.supported') as $code => $label)
                                    <option value="{{ $code }}" lang="{{ $code }}" @selected(old('language', app()->getLocale()) === $code)>{{ $label }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>

                        <x-ui.field for="billing_name" :label="__('site_customer_area.fields.billing_name')" :error="$errors->first('billing_name')" required data-span="full">
                            <x-ui.input id="billing_name" name="billing_name" :value="$value('billing_name')" maxlength="190" autocomplete="organization" required />
                        </x-ui.field>

                        <x-ui.field for="tax_office" :label="__('site_customer_area.fields.tax_office')" :error="$errors->first('tax_office')" optional>
                            <x-ui.input id="tax_office" name="tax_office" :value="$value('tax_office')" maxlength="120" autocomplete="off" />
                        </x-ui.field>

                        <x-ui.field for="tax_id" :label="__('site_customer_area.fields.tax_id')" :error="$errors->first('tax_id')" optional>
                            <x-ui.input id="tax_id" name="tax_id" :value="$value('tax_id')" maxlength="40" autocomplete="off" />
                        </x-ui.field>

                        <x-ui.field for="country_code" :label="__('site_customer_area.fields.country')" :error="$errors->first('country_code')" required>
                            <x-ui.select id="country_code" name="country_code" autocomplete="country" required>
                                @foreach ($countries as $code => $name)
                                    <option value="{{ $code }}" @selected(strtoupper((string) $value('country_code')) === $code)>{{ $name }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>

                        <x-ui.field for="city" :label="__('site_customer_area.fields.city')" :error="$errors->first('city')" optional>
                            <x-ui.input id="city" name="city" :value="$value('city')" maxlength="120" autocomplete="address-level2" />
                        </x-ui.field>

                        <x-ui.field for="postal_code" :label="__('site_customer_area.fields.postal_code')" :error="$errors->first('postal_code')" optional>
                            <x-ui.input id="postal_code" name="postal_code" :value="$value('postal_code')" maxlength="20" autocomplete="postal-code" />
                        </x-ui.field>

                        <x-ui.field for="address" :label="__('site_customer_area.fields.address')" :error="$errors->first('address')" required data-span="full">
                            <x-ui.textarea id="address" name="address" rows="3" maxlength="300" autocomplete="street-address" required>{{ $value('address') }}</x-ui.textarea>
                        </x-ui.field>

                        <x-ui.field for="invoice_email" :label="__('site_customer_area.fields.invoice_email')" :help="__('site_customer_area.profile.invoice_email_hint')" :error="$errors->first('invoice_email')" required data-span="full">
                            <x-ui.input id="invoice_email" name="invoice_email" type="email" inputmode="email" :value="$value('invoice_email')" maxlength="190" autocomplete="email" required />
                        </x-ui.field>
                    </div>

                    <div>
                        <x-ui.button type="submit" icon="check">{{ __('site_customer_area.profile.save') }}</x-ui.button>
                    </div>
                </x-ui.form>
            </x-ui.card.content>
        </x-ui.card>
    </div>
@endsection
