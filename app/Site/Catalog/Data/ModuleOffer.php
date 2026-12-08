<?php

namespace App\Site\Catalog\Data;

/**
 * Sitede gösterilen bir modül. `status` katalog verisinden türer:
 *  - `priced`  : seçili para birimi ve dönemde ek modül fiyatı var,
 *  - `addon`   : ödeme sayfasında satın alınabilir ama bu seçimde fiyat satırı yok,
 *  - `contact` : satın alınamaz; yalnız iletişim üzerinden verilir (kilitli/teklif üzerine).
 */
final readonly class ModuleOffer
{
    public const PRICED = 'priced';

    public const ADDON = 'addon';

    public const CONTACT = 'contact';

    /**
     * @param  list<array{name: string, href: ?string}>  $plans  Modülü içeren etkin planlar (ad + profil adresi).
     */
    public function __construct(
        public int $id,
        public string $key,
        public string $name,
        public ?string $description,
        public bool $purchasable,
        public ?string $amount,
        public ?string $price,
        public ?string $period,
        public ?string $profileHref,
        public array $plans,
        public string $status,
    ) {}
}
