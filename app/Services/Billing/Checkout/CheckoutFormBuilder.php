<?php

namespace App\Services\Billing\Checkout;

use App\Contracts\Billing\SellerIdentityProvider;
use App\Enums\BillingPeriod;
use App\Models\Module;

/**
 * Ham form girdisini (ilk açılışta sorgu dizesi, hatalı gönderimden dönüşte eski girdi, özet güncellemede gövde) güvenli ve
 * tutarlı bir seçime çevirir: bilinmeyen plan/para birimi/dönem sunulabilir ilk seçeneğe düşer, ülke geçerli değilse satıcı
 * ülkesi kullanılır, metin alanları kırpılır. Fiyat burada hesaplanmaz; `CheckoutPreviewer` hesaplar ve hiçbir şey yazmaz.
 */
final class CheckoutFormBuilder
{
    /** Metin alanı değerlerinin saklanan en çok uzunluğu (`CheckoutRequest` kurallarıyla aynı üst sınırlar). */
    private const FIELD_LIMITS = [
        'name' => 190, 'email' => 190, 'tax_id' => 40, 'tax_office' => 120, 'city' => 120,
        'postal_code' => 20, 'address' => 300, 'coupon' => 64,
    ];

    public function __construct(
        private readonly CheckoutCatalog $catalog,
        private readonly CheckoutPreviewer $previewer,
        private readonly CountryList $countries,
        private readonly SellerIdentityProvider $seller,
    ) {}

    /** @param array<string, mixed> $input */
    public function build(array $input, string $locale, ?string $ip): CheckoutForm
    {
        $plans = $this->catalog->plans();
        $plan = $plans->firstWhere('code', $this->text($input, 'plan', 64)) ?? $plans->first();
        $country = $this->country($input);

        $currencies = $plan === null ? [] : $this->catalog->currenciesFor($plan);
        $requested = $this->text($input, 'currency', 3);
        $currency = in_array($requested, $currencies, true) ? $requested : $this->catalog->suggestedCurrency($country, $currencies);

        $periods = $plan === null || $currency === null ? [] : $this->catalog->periods($plan, $currency);
        $requestedPeriod = $this->text($input, 'period', 16);
        $period = collect($periods)->first(fn (BillingPeriod $candidate): bool => $candidate->value === $requestedPeriod) ?? ($periods[0] ?? null);

        $addons = $this->catalog->addons($plan);
        $chosen = array_map('strval', array_filter((array) ($input['modules'] ?? []), 'is_scalar'));
        $moduleIds = $addons->filter(fn (Module $module): bool => in_array($module->key, $chosen, true))->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $chosenKeys = $addons->whereIn('id', $moduleIds)->pluck('key')->map(fn ($key): string => (string) $key)->values()->all();

        $values = $this->values($input);
        $kind = InvoiceKind::resolve($input['invoice_type'] ?? null, $values['tax_id']);

        $selection = $plan !== null && $currency !== null && $period !== null
            ? new CheckoutSelection($plan->id, $moduleIds, $period, $currency, $values['coupon'] !== '' ? $values['coupon'] : null)
            : null;

        $preview = $selection === null
            ? null
            : $this->previewer->preview($selection, $country, $kind->usesTaxId() ? $values['tax_id'] : null, $locale, $ip);

        return new CheckoutForm(
            $locale, $plans, $plan, $addons, $chosenKeys, $currencies, $currency, $periods, $period, $selection,
            $country, $this->countries->names($locale), $kind, $values, $preview,
        );
    }

    /** @param array<string, mixed> $input */
    private function country(array $input): string
    {
        $country = strtoupper($this->text($input, 'country', 2));

        return $this->countries->has($country) ? $country : $this->seller->countryCode();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function values(array $input): array
    {
        $values = [];

        foreach (self::FIELD_LIMITS as $field => $limit) {
            $values[$field] = $this->text($input, $field, $limit);
        }

        return $values;
    }

    /**
     * Girdiyi kırpılmış metne çevirir; dizi/nesne gibi metin olmayan değerler boş sayılır.
     *
     * @param  array<string, mixed>  $input
     */
    private function text(array $input, string $key, int $limit): string
    {
        $value = $input[$key] ?? null;

        return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
    }
}
