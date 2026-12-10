<?php

namespace App\Site\Catalog;

use App\Enums\Billing\ItemKind;
use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Enums\BillingPeriod;
use App\Models\Module;
use App\Models\ModulePrice;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Billing\Pricing\PriceQuoter;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Billing\Pricing\QuoteRequest;
use App\Services\Billing\Tax\TaxContext;
use App\Support\Seo\SeoEpoch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Sitede gösterilen birim fiyatların tek kaynağı: fiyatlar ödeme sayfasıyla AYNI fiyatlama servisinden (`PriceQuoter`,
 * brick/math, para birimine HalfUp yuvarlama) geçer; sitede görünen tutar ile ödenecek net tutar ayrışamaz.
 *
 * Fiyatlar KDV HARİÇ (net birim fiyat) gösterilir; vergi ödeme adımında eklenir. Bir (para birimi, dönem) çifti için TÜM etkin
 * plan ve modül tek teklifte fiyatlanır ve sonuç `SeoEpoch` sayacıyla anahtarlı önbelleğe alınır: plan, modül ya da fiyat satırı
 * değişince sayaç artar ve eski sonuç erişilemez kalır; bot trafiği fiyat hesabını yeniden yapmaz.
 */
final class PriceBook
{
    /** Önbellek ömrü (saniye); yalnız depo temizliği içindir, geçerlilik sayaçtan gelir. */
    private const TTL = 86400;

    /** @var array<string, array<string, string>> Aynı istekte yinelenen okumalar için sayaç anahtarlı kopya. */
    private array $memo = [];

    public function __construct(private readonly PriceQuoter $quoter) {}

    /**
     * Para birimi ve dönemde fiyatı olan her kalemin yuvarlanmış net birim fiyatı.
     *
     * @return array<string, string> `plan:{id}` / `module:{id}` => dört ondalıklı tutar metni.
     */
    public function unitPrices(string $currency, BillingPeriod $period): array
    {
        if ($currency === '') {
            return [];
        }

        $key = sprintf('site:catalog:prices:%d:%s:%s', SeoEpoch::current(), $currency, $period->value);
        $cached = $this->memo[$key] ?? Cache::get($key);

        if (is_array($cached)) {
            return $this->memo[$key] = $cached;
        }

        try {
            $prices = $this->compute($currency, $period);
        } catch (PriceUnavailable) {
            // Hesap sırasında bir kalem katalogdan kalktı (yarış): bu istekte fiyat gösterilmez, sonuç saklanmaz.
            return [];
        }

        Cache::put($key, $prices, self::TTL);

        return $this->memo[$key] = $prices;
    }

    /** Anahtar üretici: `plan:3`. */
    public static function key(ItemKind $kind, int $id): string
    {
        return $kind->value.':'.$id;
    }

    /** @return array<string, string> */
    private function compute(string $currency, BillingPeriod $period): array
    {
        $planIds = PlanPrice::query()
            ->where('currency', $currency)
            ->where('billing_period', $period->value)
            ->whereIn('plan_id', Plan::query()->select('id')->where('is_active', true))
            ->pluck('plan_id');

        $moduleIds = ModulePrice::query()
            ->where('currency', $currency)
            ->where('billing_period', $period->value)
            ->whereIn('module_id', Module::query()->select('id')->where('is_active', true))
            ->pluck('module_id');

        $items = [
            ...array_values($planIds->map(fn (mixed $id): QuoteItem => QuoteItem::plan((int) $id))->all()),
            ...array_values($moduleIds->map(fn (mixed $id): QuoteItem => QuoteItem::module((int) $id))->all()),
        ];

        if ($items === []) {
            return [];
        }

        $seller = (string) config('billing.seller_country');
        $quote = $this->quoter->quote(new QuoteRequest(
            $currency,
            $period,
            $items,
            new TaxContext($seller, $seller, TaxIdType::None, TaxIdStatus::Unchecked, false, CarbonImmutable::now()),
            (string) config('locales.default'),
        ));

        $prices = [];

        foreach ($quote->lines as $line) {
            $prices[self::key($line->kind, $line->targetId)] = $line->unitAmount;
        }

        return $prices;
    }
}
