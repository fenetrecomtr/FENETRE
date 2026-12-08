<?php

namespace App\Services\Billing\Tax;

use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Models\Billing\BillingProfile;
use Carbon\CarbonImmutable;

/**
 * Vergi kararının girdisi: satıcı/alıcı ülkesi, alıcının vergi kimliği durumu ve işletme olup olmadığı.
 * Tarih, oran geçerlilik döneminin belirlenmesinde kullanılır.
 */
final readonly class TaxContext
{
    public function __construct(
        public string $sellerCountry,
        public string $buyerCountry,
        public TaxIdType $taxIdType,
        public TaxIdStatus $taxIdStatus,
        public bool $isBusiness,
        public CarbonImmutable $date,
    ) {}

    /** Faturalama profilinden bağlam üretir: vergi numarası olan (bireysel TCKN hariç) alıcı işletme sayılır. */
    public static function fromProfile(BillingProfile $profile, string $sellerCountry, ?CarbonImmutable $date = null): self
    {
        $isBusiness = $profile->tax_id !== null
            && ! in_array($profile->tax_id_type, [TaxIdType::None, TaxIdType::TrTckn], true);

        return new self(
            $sellerCountry,
            $profile->country_code,
            $profile->tax_id_type,
            $profile->tax_id_status,
            $isBusiness,
            $date ?? CarbonImmutable::now(),
        );
    }
}
