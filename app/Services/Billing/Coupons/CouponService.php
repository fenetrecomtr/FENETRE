<?php

namespace App\Services\Billing\Coupons;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\CouponDuration;
use App\Enums\Billing\CouponRejection;
use App\Enums\Billing\CouponScope;
use App\Enums\Billing\CouponType;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Models\Billing\Coupon;
use App\Models\Billing\CouponRedemption;
use App\Models\Billing\Order;
use App\Models\Customer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Kupon kuralları: bulma, uygunluk, kalem bazlı indirim hesabı, kullanım hakkı ayırma ve iptalde geri verme.
 * Kullanım hakkı sipariş yerleştirilirken AYRILIR; sipariş iptal/süre aşımında serbest bırakılır (satır silinmez).
 */
final class CouponService
{
    public function __construct(private readonly MoneyCalculator $money) {}

    /**
     * Kodu bulur ve para birimi/müşteri bağlamında uygunluğunu doğrular. `$renewal` true ise abonelik yenilemesidir:
     * kupon aboneliğin ilk siparişinde hak ettiği süre/dönem boyunca sürer (bkz. `rejection`).
     *
     * @throws CouponRejected
     */
    public function resolve(string $code, string $currency, ?Customer $customer = null, ?CarbonInterface $at = null, bool $renewal = false): Coupon
    {
        $coupon = Coupon::query()->where('code', Coupon::normalizeCode($code))->first();

        if ($coupon === null) {
            throw new CouponRejected(CouponRejection::NotFound);
        }

        $rejection = $this->rejection($coupon, $currency, $customer, $at ?? now(), $renewal);

        if ($rejection !== null) {
            throw new CouponRejected($rejection);
        }

        return $coupon;
    }

    /**
     * Kuponun uygulanamama nedeni; uygulanabiliyorsa null. Yenileme siparişinde kupon hakkı ilk siparişte kazanılmıştır:
     * süre, kullanım sınırı, pasifleştirme ve ilk sipariş koşulu tekrar sorgulanmaz (yoksa tekrarlı/süresiz kuponlar
     * `max_per_customer` yüzünden ikinci dönemde düşerdi); yalnız para birimi desteği aranır.
     */
    public function rejection(Coupon $coupon, string $currency, ?Customer $customer, CarbonInterface $at, bool $renewal = false): ?CouponRejection
    {
        if ($renewal) {
            return $coupon->type === CouponType::Fixed && ! $coupon->amounts()->where('currency', $currency)->exists() ? CouponRejection::CurrencyNotSupported : null;
        }

        return match (true) {
            ! $coupon->is_active => CouponRejection::Inactive,
            $coupon->valid_from !== null && $at->lt($coupon->valid_from) => CouponRejection::NotStarted,
            $coupon->valid_until !== null && $at->gt($coupon->valid_until) => CouponRejection::Expired,
            $coupon->type === CouponType::Fixed && ! $coupon->amounts()->where('currency', $currency)->exists() => CouponRejection::CurrencyNotSupported,
            $coupon->max_redemptions !== null && $this->activeRedemptions($coupon)->count() >= $coupon->max_redemptions => CouponRejection::MaxRedemptions,
            $customer !== null && $this->activeRedemptions($coupon)->where('customer_id', $customer->id)->count() >= $coupon->max_per_customer => CouponRejection::MaxPerCustomer,
            $customer !== null && $coupon->first_order_only && $this->hasPriorOrder($customer) => CouponRejection::FirstOrderOnly,
            default => null,
        };
    }

    /**
     * Kalem başına indirim tutarları (girdiyle aynı sırada). Yüzde kuponda her uygun kalemin yüzdesi; sabit kuponda
     * para birimi tutarı uygun kalemlere kuruş kaybı olmadan paylaştırılır ve kalem tutarını aşmaz.
     *
     * @param  list<CouponLine>  $lines
     * @return list<string>
     *
     * @throws CouponRejected Uygun kalem yoksa
     */
    public function discounts(Coupon $coupon, string $currency, array $lines): array
    {
        $eligible = array_keys(array_filter($lines, fn (CouponLine $line): bool => $this->appliesTo($coupon, $line)));

        if ($eligible === []) {
            throw new CouponRejected(CouponRejection::NotApplicable);
        }

        $discounts = array_fill(0, count($lines), $this->money->round('0', $currency));

        if ($coupon->type === CouponType::Percent) {
            foreach ($eligible as $index) {
                $discounts[$index] = $this->money->percentOf($lines[$index]->grossAmount, (string) $coupon->percent_off, $currency);
            }

            return array_values($discounts);
        }

        $amountOff = (string) $coupon->amounts()->where('currency', $currency)->value('amount_off');
        $grossTotal = $this->money->sum(array_map(fn (int $index): string => $lines[$index]->grossAmount, $eligible));
        $budget = $this->money->compare($amountOff, $grossTotal) > 0 ? $grossTotal : $this->money->round($amountOff, $currency);

        if ($this->money->isZero($grossTotal)) {
            return $discounts;
        }

        $shares = $this->money->allocate($budget, array_map(fn (int $index): string => $lines[$index]->grossAmount, $eligible), $currency);

        foreach ($eligible as $position => $index) {
            $discounts[$index] = $shares[$position];
        }

        return array_values($discounts);
    }

    /** Aboneliğe yazılacak başlangıç kupon dönem sayacı: tek sefer 1, tekrarlı N, süresiz null. */
    public function initialCycles(Coupon $coupon): ?int
    {
        return match ($coupon->duration) {
            CouponDuration::Once => 1,
            CouponDuration::Repeating => $coupon->duration_cycles,
            CouponDuration::Forever => null,
        };
    }

    /**
     * Kullanım hakkını sipariş için ayırır. Kupon satırı kilitlenir; sınırlar yeniden doğrulanır (yarış durumu).
     *
     * @throws CouponRejected
     */
    public function reserve(Coupon $coupon, Order $order, Customer $customer, string $discountAmount): CouponRedemption
    {
        return DB::transaction(function () use ($coupon, $order, $customer, $discountAmount): CouponRedemption {
            $locked = Coupon::query()->whereKey($coupon->id)->lockForUpdate()->firstOrFail();

            $rejection = $this->rejection($locked, $order->currency->value, $customer, now(), $order->type === OrderType::Renewal);

            if ($rejection !== null) {
                throw new CouponRejected($rejection);
            }

            $redemption = new CouponRedemption;
            $redemption->forceFill([
                'coupon_id' => $locked->id,
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'subscription_id' => $order->subscription_id,
                'currency' => $order->currency->value,
                'discount_amount' => $discountAmount,
                'redeemed_at' => now(),
            ])->save();

            return $redemption;
        });
    }

    /** Siparişin kupon kullanım hakkını geri verir (iptal/süre aşımı); serbest bırakılan satır sayısını döndürür. */
    public function releaseForOrder(Order $order): int
    {
        $released = 0;

        foreach ($order->couponRedemptions()->whereNull('released_at')->get() as $redemption) {
            $redemption->forceFill(['released_at' => now()])->save();
            $released++;
        }

        return $released;
    }

    private function appliesTo(Coupon $coupon, CouponLine $line): bool
    {
        return match ($coupon->applies_to) {
            CouponScope::Order => true,
            CouponScope::Plans => $line->kind === ItemKind::Plan,
            CouponScope::Modules => $line->kind === ItemKind::Module,
            CouponScope::Specific => $coupon->targets()
                ->where('target_type', $line->kind->value)
                ->where('target_id', $line->targetId)
                ->exists(),
        };
    }

    /** @return Builder<CouponRedemption> Hakkı serbest bırakılmamış kullanımlar (yenileme siparişleri sınıra sayılmaz) */
    private function activeRedemptions(Coupon $coupon): Builder
    {
        return CouponRedemption::query()->where('coupon_id', $coupon->id)->whereNull('released_at')
            ->whereHas('order', fn (Builder $order) => $order->where('type', '!=', OrderType::Renewal->value));
    }

    /** Müşterinin yerleştirilmiş ve iptal/süre aşımı olmamış bir siparişi var mı? */
    private function hasPriorOrder(Customer $customer): bool
    {
        return Order::query()
            ->where('customer_id', $customer->id)
            ->whereNotNull('placed_at')
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Expired->value, OrderStatus::Failed->value])
            ->exists();
    }
}
