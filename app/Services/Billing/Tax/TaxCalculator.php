<?php

namespace App\Services\Billing\Tax;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\TaxBlockReason;
use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Enums\Billing\TaxTreatment;
use App\Models\Billing\TaxRate;
use Carbon\CarbonImmutable;

/**
 * Vergi kararı ve tutar dağıtımı.
 *
 * Karar kuralları (hukuki danışman onayı gerektirir; kod yalnız tabloyu uygular, hukuki iddiada bulunmaz):
 *  - alıcı satıcıyla aynı ülkede  -> yurt içi KDV (`tax_rates` varsayılan oranı);
 *  - AB işletmesi, doğrulanmış KDV no -> ters vergi (oran 0); numara yok/geçersiz/doğrulanamıyor -> engelli;
 *  - AB bireysel -> yalnız OSS açıksa varış ülkesi oranı, değilse engelli;
 *  - diğer ülke işletmesi -> hizmet ihracatı istisnası (oran 0); bireysel -> engelli.
 */
final class TaxCalculator
{
    /** AB üye devletleri (ISO 3166-1 alpha-2). */
    private const EU_MEMBER_STATES = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE',
        'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
    ];

    public function __construct(private readonly MoneyCalculator $money) {}

    /** Alıcı ülke AB üyesi mi? */
    public function isEuMember(string $countryCode): bool
    {
        return in_array(strtoupper($countryCode), self::EU_MEMBER_STATES, true);
    }

    public function decide(TaxContext $context): TaxDecision
    {
        $seller = strtoupper($context->sellerCountry);
        $buyer = strtoupper($context->buyerCountry);

        if ($buyer === $seller) {
            return $this->domestic($seller, $context->date);
        }

        if ($this->isEuMember($buyer)) {
            return $context->isBusiness ? $this->euBusiness($context) : $this->euConsumer($buyer, $context->date);
        }

        if ($context->isBusiness) {
            return TaxDecision::apply(TaxTreatment::ExportExempt, '0.0000', 'billing.tax_notes.export_exempt');
        }

        return TaxDecision::blocked(TaxBlockReason::IndividualNotSupported);
    }

    /**
     * Net kalem tutarlarının vergisini hesaplar. Toplam vergi, net toplamın oran grubu üzerinden bir kez yuvarlanır;
     * kalem vergileri ayrı yuvarlanır ve aradaki yuvarlama farkı SON kaleme eklenir (kalem toplamı = belge vergisi).
     *
     * @param  list<string>  $netAmounts  Para birimine yuvarlanmış net kalem tutarları
     * @return list<string> Kalem başına vergi (aynı sırada)
     */
    public function distribute(TaxDecision $decision, array $netAmounts, string $currency): array
    {
        if ($netAmounts === []) {
            return [];
        }

        $totalTax = $this->money->percentOf($this->money->sum($netAmounts), $decision->rate, $currency);
        $taxes = array_map(fn (string $net): string => $this->money->percentOf($net, $decision->rate, $currency), $netAmounts);

        $difference = $this->money->subtract($totalTax, $this->money->sum($taxes));
        $last = array_key_last($taxes);
        $taxes[$last] = $this->money->add($taxes[$last], $difference);

        return $taxes;
    }

    private function domestic(string $country, CarbonImmutable $date): TaxDecision
    {
        if (! (bool) config('billing.sell_domestic')) {
            return TaxDecision::blocked(TaxBlockReason::DomesticSalesDisabled);
        }

        $rate = $this->defaultRate($country, $date);

        return $rate === null
            ? TaxDecision::blocked(TaxBlockReason::RateMissing)
            : TaxDecision::apply(TaxTreatment::DomesticVat, $rate);
    }

    private function euBusiness(TaxContext $context): TaxDecision
    {
        if ($context->taxIdType !== TaxIdType::EuVat) {
            return TaxDecision::blocked(TaxBlockReason::VatNumberRequired);
        }

        return match ($context->taxIdStatus) {
            TaxIdStatus::Valid => TaxDecision::apply(TaxTreatment::ReverseCharge, '0.0000', 'billing.tax_notes.reverse_charge'),
            TaxIdStatus::Unavailable => TaxDecision::blocked(TaxBlockReason::VatVerificationUnavailable),
            TaxIdStatus::Unchecked => TaxDecision::blocked(TaxBlockReason::VatNotVerified),
            TaxIdStatus::Invalid => TaxDecision::blocked(TaxBlockReason::VatNumberRequired),
        };
    }

    private function euConsumer(string $buyerCountry, CarbonImmutable $date): TaxDecision
    {
        if (! (bool) config('billing.oss.enabled')) {
            return TaxDecision::blocked(TaxBlockReason::OssDisabled);
        }

        $rate = $this->defaultRate($buyerCountry, $date);

        return $rate === null
            ? TaxDecision::blocked(TaxBlockReason::RateMissing)
            : TaxDecision::apply(TaxTreatment::OssDestination, $rate, 'billing.tax_notes.oss_destination');
    }

    /** Ülkenin verilen günde yürürlükteki varsayılan oranı (yüzde); yoksa null. */
    private function defaultRate(string $country, CarbonImmutable $date): ?string
    {
        $rate = TaxRate::query()
            ->where('country_code', $country)
            ->where('is_default', true)
            ->effectiveOn($date)
            ->orderByDesc('valid_from')
            ->first();

        return $rate?->rate;
    }
}
