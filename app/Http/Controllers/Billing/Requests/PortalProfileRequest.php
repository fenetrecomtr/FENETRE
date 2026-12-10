<?php

namespace App\Http\Controllers\Billing\Requests;

use App\Services\Billing\Checkout\CountryList;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Müşteri alanı fatura bilgisi güncelleme formu. */
final class PortalProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Dizi gelirse olduğu gibi bırakılır; `string` kuralı 422 verir.
        $country = $this->input('country_code');

        $this->merge(['country_code' => is_string($country) ? strtoupper(trim($country)) : $country]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'language' => ['sometimes', 'string', Rule::in(array_keys((array) config('locales.supported')))],
            'billing_name' => ['required', 'string', 'max:190'],
            'tax_office' => ['nullable', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'country_code' => ['bail', 'required', 'string', 'size:2', fn (string $attribute, mixed $value, Closure $fail) => app(CountryList::class)->has((string) $value) ? null : $fail(__('validation.in', ['attribute' => __('site_customer_area.fields.country')]))],
            'city' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:300'],
            'invoice_email' => ['required', 'email:rfc', 'max:190'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'language' => __('site_customer_area.fields.language'),
            'billing_name' => __('site_customer_area.fields.billing_name'),
            'tax_office' => __('site_customer_area.fields.tax_office'),
            'tax_id' => __('site_customer_area.fields.tax_id'),
            'country_code' => __('site_customer_area.fields.country'),
            'city' => __('site_customer_area.fields.city'),
            'postal_code' => __('site_customer_area.fields.postal_code'),
            'address' => __('site_customer_area.fields.address'),
            'invoice_email' => __('site_customer_area.fields.invoice_email'),
        ];
    }

    /**
     * @return array{billing_name: string, tax_office: ?string, tax_id: ?string, country_code: string, city: ?string, postal_code: ?string, address: string, invoice_email: string}
     */
    public function profileData(): array
    {
        return [
            'billing_name' => trim((string) $this->input('billing_name')),
            'tax_office' => $this->filled('tax_office') ? trim((string) $this->input('tax_office')) : null,
            'tax_id' => $this->filled('tax_id') ? (string) $this->input('tax_id') : null,
            'country_code' => (string) $this->input('country_code'),
            'city' => $this->filled('city') ? trim((string) $this->input('city')) : null,
            'postal_code' => $this->filled('postal_code') ? trim((string) $this->input('postal_code')) : null,
            'address' => trim((string) $this->input('address')),
            'invoice_email' => trim((string) $this->input('invoice_email')),
        ];
    }
}
