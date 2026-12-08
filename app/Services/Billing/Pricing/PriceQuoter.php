<?php

namespace App\Services\Billing\Pricing;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\ItemKind;
use App\Models\Billing\Subscription;
use App\Models\Module;
use App\Models\ModulePrice;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Billing\Coupons\CouponLine;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Coupons\CouponService;
use App\Services\Billing\ExchangeRates\ExchangeRateService;
use App\Services\Billing\Profiles\BillingProfileResolver;
use App\Services\Billing\Tax\TaxCalculator;
use App\Services\Billing\Tax\TaxContext;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Fiyat teklifi üretici: katalog fiyatı (veya dondurulmuş abonelik fiyatı) -> orantı -> kupon -> vergi -> kur anlık görüntüsü.
 *
 * Fiyatlar KDV HARİÇ (net) tutulur; vergi son adımda eklenir. Para birimi başına katalog satırı zorunludur: fiyat
 * kur çevirisiyle türetilmez, eksik satır o para biriminde satılamaz demektir. Hesaplar `brick/math` ile yapılır.
 */
final class PriceQuoter
{
    public function __construct(
        private readonly MoneyCalculator $money,
        private readonly ProrationCalculator $proration,
        private readonly CouponService $coupons,
        private readonly TaxCalculator $tax,
        private readonly ExchangeRateService $rates,
        private readonly BillingProfileResolver $profiles,
    ) {}

    /**
     * @throws PriceUnavailable Kalemin fiyat satırı yoksa
     * @throws CouponRejected Kupon uygulanamıyorsa
     * @throws InvalidArgumentException Kalem listesi boş veya tekrarlıysa
     */
    public function quote(QuoteRequest $request): Quote
    {
        $this->assertItems($request);

        $currency = $request->currency;
        $decision = $this->tax->decide($request->taxContext);

        /** @var list<array{item: QuoteItem, description: string, unit: string, gross: string, days: ?int, totalDays: ?int}> $priced */
        $priced = array_map(fn (QuoteItem $item): array => $this->price($item, $request), $request->items);

        $coupon = $request->couponCode === null
            ? null
            : $this->coupons->resolve($request->couponCode, $currency, $request->customer, null, $request->renewal);

        $discounts = $coupon === null
            ? array_fill(0, count($priced), $this->money->round('0', $currency))
            : $this->coupons->discounts($coupon, $currency, array_map(
                fn (array $line): CouponLine => new CouponLine($line['item']->kind, $line['item']->targetId, $line['gross']),
                $priced,
            ));

        $nets = array_map(
            fn (array $line, string $discount): string => $this->money->subtract($line['gross'], $discount),
            $priced,
            $discounts,
        );

        $taxes = $decision->isBlocked() ? array_fill(0, count($nets), $this->money->round('0', $currency)) : $this->tax->distribute($decision, $nets, $currency);

        $lines = [];

        foreach ($priced as $index => $line) {
            $lines[] = new QuoteLine(
                $line['item']->kind,
                $line['item']->targetId,
                $line['description'],
                $request->billingPeriod,
                $line['unit'],
                $line['gross'],
                $discounts[$index],
                $nets[$index],
                $decision->rate,
                $taxes[$index],
                $this->money->add($nets[$index], $taxes[$index]),
                $line['days'],
                $line['totalDays'],
            );
        }

        $subtotal = $this->money->sum(array_column($priced, 'gross'));
        $discountTotal = $this->money->sum($discounts);
        $taxTotal = $this->money->sum($taxes);
        $total = $this->money->sum(array_map(fn (QuoteLine $line): string => $line->total, $lines));
        $snapshot = $this->rates->snapshot($total, $currency);

        return new Quote(
            $currency,
            $request->billingPeriod,
            $lines,
            $subtotal,
            $discountTotal,
            $taxTotal,
            $total,
            $decision,
            $coupon,
            $request->proration !== null && $this->money->isZero($subtotal),
            $snapshot?->currency,
            $snapshot?->rate,
            $snapshot?->amount,
        );
    }

    /**
     * Mevcut aboneliğin bir sonraki dönem yenileme teklifi: kalemler DONDURULMUŞ birim fiyatla (geçerli bekleyen
     * yeniden fiyatlama dahil) fiyatlanır; katalog fiyat değişikliği mevcut aboneliği etkilemez.
     */
    public function quoteRenewal(Subscription $subscription, string $locale, ?CarbonImmutable $at = null): Quote
    {
        $at ??= CarbonImmutable::now();
        $renewalStart = $subscription->current_period_end;

        $items = $subscription->items()
            ->where('status', '!=', 'removed')
            ->get()
            ->reject(fn ($item): bool => $item->status->value === 'scheduled_removal')
            ->map(function ($item) use ($renewalStart): QuoteItem {
                $amount = $item->pending_unit_amount !== null && $item->pending_effective_at !== null && $item->pending_effective_at->lte($renewalStart)
                    ? $item->pending_unit_amount
                    : $item->unit_amount;

                return $item->kind === ItemKind::Plan
                    ? QuoteItem::plan((int) $item->plan_id, $amount)
                    : QuoteItem::module((int) $item->module_id, $amount);
            })
            ->values()
            ->all();

        $customer = $subscription->customer()->firstOrFail();
        $profile = $this->profiles->forCustomer($customer);

        return $this->quote(new QuoteRequest(
            $subscription->currency->value,
            $subscription->billing_period,
            $items,
            TaxContext::fromProfile($profile, (string) config('billing.seller_country'), $at),
            $locale,
            customer: $customer,
        ));
    }

    /**
     * Tek kalemi fiyatlar: katalog/dondurulmuş birim fiyat ve (varsa) orantılı indirim öncesi tutar.
     *
     * @return array{item: QuoteItem, description: string, unit: string, gross: string, days: ?int, totalDays: ?int}
     */
    private function price(QuoteItem $item, QuoteRequest $request): array
    {
        $currency = $request->currency;
        $period = $request->billingPeriod->value;
        $model = $item->kind === ItemKind::Plan ? Plan::query()->find($item->targetId) : Module::query()->find($item->targetId);

        if ($model === null || ! $model->is_active) {
            throw new PriceUnavailable($item->kind, $item->targetId, $currency, $period);
        }

        $unit = $item->frozenUnitAmount ?? $this->catalogPrice($item, $currency, $period);
        $unit = $this->money->round($unit, $currency);
        $days = $totalDays = null;
        $gross = $unit;

        if ($request->proration !== null) {
            $result = $this->proration->prorate($unit, $request->proration, $currency);
            [$days, $totalDays] = [$result->remainingDays, $result->totalDays];
            $gross = $this->belowProrationThreshold($result->amount) ? $this->money->round('0', $currency) : $result->amount;
        }

        return [
            'item' => $item,
            'description' => $this->describe($model, $request->locale),
            'unit' => $unit,
            'gross' => $gross,
            'days' => $days,
            'totalDays' => $totalDays,
        ];
    }

    private function catalogPrice(QuoteItem $item, string $currency, string $period): string
    {
        $row = $item->kind === ItemKind::Plan
            ? PlanPrice::query()->where('plan_id', $item->targetId)->where('currency', $currency)->where('billing_period', $period)->first()
            : ModulePrice::query()->where('module_id', $item->targetId)->where('currency', $currency)->where('billing_period', $period)->first();

        if ($row === null) {
            throw new PriceUnavailable($item->kind, $item->targetId, $currency, $period);
        }

        return $row->amount;
    }

    /** Orantılı bedel eşiğin altındaysa kalem "sonraki yenilemeye kadar ücretsiz" sayılır. */
    private function belowProrationThreshold(string $amount): bool
    {
        return $this->money->compare($amount, (string) config('billing.proration.min_amount')) < 0;
    }

    /** Siparişin dilinde dondurulmuş kalem açıklaması (katalog adı çevirisi; dil yoksa yedek dile düşer). */
    private function describe(Plan|Module $model, string $locale): string
    {
        return (string) $model->getTranslation('name', $locale);
    }

    private function assertItems(QuoteRequest $request): void
    {
        if ($request->items === []) {
            throw new InvalidArgumentException('Fiyat teklifi için en az bir kalem gerekir.');
        }

        $keys = array_map(fn (QuoteItem $item): string => $item->kind->value.':'.$item->targetId, $request->items);

        if (count($keys) !== count(array_unique($keys))) {
            throw new InvalidArgumentException('Aynı plan/modül tek teklifte iki kez bulunamaz.');
        }
    }
}
