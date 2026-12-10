<?php

namespace App\Http\Controllers\Billing\Requests;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\Module;
use App\Services\Billing\Checkout\CheckoutBuyer;
use App\Services\Billing\Checkout\CheckoutCatalog;
use App\Services\Billing\Checkout\CheckoutContext;
use App\Services\Billing\Checkout\CheckoutSelection;
use App\Services\Billing\Checkout\CountryList;
use App\Site\Forms\FormToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ödeme formu (özet güncelleme ve siparişi tamamlama). Tutar alanı kabul edilmez; fiyat yalnız sunucuda hesaplanır.
 * `action=preview` yalnız seçim ve ülkeyi, `action=place` tüm fatura bilgisi ve onayları ister.
 */
final class CheckoutRequest extends FormRequest
{
    public const ACTION_PREVIEW = 'preview';

    public const ACTION_PLACE = 'place';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Yalnız metin değerler temizlenir; dizi gelirse olduğu gibi kalır ve `string` kuralı 422 verir.
        $country = $this->input('country');
        $email = $this->input('email');

        $this->merge([
            'country' => is_string($country) ? strtoupper(trim($country)) : $country,
            'email' => is_string($email) ? trim($email) : $email,
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $placing = $this->placing();
        $required = $placing ? 'required' : 'nullable';

        return [
            'action' => ['required', Rule::in([self::ACTION_PREVIEW, self::ACTION_PLACE])],
            'plan' => ['required', 'string', 'max:64'],
            'modules' => ['nullable', 'array', 'max:50'],
            'modules.*' => ['string', 'max:64'],
            'period' => ['required', Rule::enum(BillingPeriod::class)],
            'currency' => ['required', Rule::enum(Currency::class)],
            'coupon' => ['nullable', 'string', 'max:64'],
            'country' => ['bail', 'required', 'string', 'size:2', fn (string $attribute, mixed $value, \Closure $fail) => app(CountryList::class)->has((string) $value) ? null : $fail(__('validation.in', ['attribute' => __('billing_checkout.fields.country')]))],
            'name' => [$required, 'string', 'max:190'],
            'email' => [$required, 'email:rfc', 'max:190'],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'tax_office' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address' => [$required, 'string', 'max:300'],
            'accept_terms' => $placing ? ['accepted'] : ['nullable'],
            'checkout_token' => $placing ? ['required', 'string', 'min:20', 'max:100'] : ['nullable', 'string', 'max:100'],
            'expected_total' => ['nullable', 'regex:/^\d{1,15}(\.\d{1,4})?$/'],
            FormToken::HONEYPOT => ['nullable', 'string', 'max:255'],
            'rendered_at' => ['nullable', 'string', 'max:600'],
            'cf-turnstile-response' => ['nullable', 'string', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return collect(['plan', 'period', 'currency', 'coupon', 'country', 'name', 'email', 'tax_id', 'tax_office', 'city', 'postal_code', 'address', 'accept_terms'])
            ->mapWithKeys(fn (string $field): array => [$field => __('billing_checkout.fields.'.$field)])
            ->all();
    }

    public function placing(): bool
    {
        return $this->input('action') === self::ACTION_PLACE;
    }

    /** Bal tuzağı alanı doluysa istek otomatik sayılır. */
    public function honeypotTripped(): bool
    {
        return filled($this->input(FormToken::HONEYPOT));
    }

    /** Plan kodu ve modül anahtarlarını kimliklere çevirir; plan satılabilir değilse null. */
    public function selection(CheckoutCatalog $catalog): ?CheckoutSelection
    {
        $plan = $catalog->plan((string) $this->input('plan'));

        if ($plan === null) {
            return null;
        }

        $keys = array_values(array_unique(array_map('strval', (array) $this->input('modules', []))));
        $addons = $catalog->addons($plan)->filter(fn (Module $module): bool => in_array($module->key, $keys, true));

        return new CheckoutSelection(
            $plan->id,
            array_values(array_map(fn ($id): int => (int) $id, $addons->pluck('id')->all())),
            BillingPeriod::from((string) $this->input('period')),
            (string) $this->input('currency'),
            $this->filled('coupon') ? trim((string) $this->input('coupon')) : null,
        );
    }

    public function buyer(string $locale): CheckoutBuyer
    {
        return new CheckoutBuyer(
            trim((string) $this->input('name')),
            (string) $this->input('email'),
            (string) $this->input('country'),
            $this->filled('tax_id') ? (string) $this->input('tax_id') : null,
            $this->filled('tax_office') ? trim((string) $this->input('tax_office')) : null,
            $this->filled('city') ? trim((string) $this->input('city')) : null,
            $this->filled('postal_code') ? trim((string) $this->input('postal_code')) : null,
            $this->filled('address') ? trim((string) $this->input('address')) : null,
            $locale,
        );
    }

    public function context(): CheckoutContext
    {
        return new CheckoutContext($this->ip(), $this->userAgent());
    }
}
