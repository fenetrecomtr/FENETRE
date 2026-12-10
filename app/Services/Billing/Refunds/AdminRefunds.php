<?php

namespace App\Services\Billing\Refunds;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundReason;
use App\Enums\Billing\RefundStatus;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Services\Billing\Gateways\Data\RefundRequest;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Processing\PaymentLock;
use App\Services\Billing\Gateways\Processing\RefundSettler;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Yöneticinin başlattığı iade. İade önce bekleyen satır olarak açılır (sağlayıcıya idempotency anahtarı olarak
 * `public_id` gider), sağlayıcıdan sonuç alınınca `RefundSettler` kredi notu, defter ve ödeme/sipariş durumunu yazar.
 * Havale/EFT ödemelerinde sağlayıcı çağrısı yoktur; para iadesi banka dışında yapılır ve kayıt hemen başarılı sayılır.
 * Yetki ve parola doğrulaması çağıranın işidir.
 */
final class AdminRefunds
{
    /** İstek kimliğini (`Idempotency-Key`) tekilleştiren, bu yüzden güvenle yeniden iletilebilen sürücüler. */
    private const IDEMPOTENT_GATEWAYS = [GatewayKey::Stripe, GatewayKey::Fake];

    public function __construct(
        private readonly GatewayRouter $gateways,
        private readonly RefundSettler $settler,
        private readonly MoneyCalculator $money,
    ) {}

    /** Ödemeden iade edilebilecek kalan tutar (başarılı ve bekleyen iadeler düşülür). */
    public function remaining(Payment $payment): string
    {
        $committed = $this->money->sum(array_values(
            $payment->refunds()->whereIn('status', [RefundStatus::Succeeded->value, RefundStatus::Pending->value])->get()->map(fn (Refund $refund): string => $refund->amount)->all(),
        ));

        return $this->money->subtract($payment->amount, $committed);
    }

    /** İade edilebilir bir ödeme mi? (tahsil edilmiş ve kalan tutar var) */
    public function isRefundable(Payment $payment): bool
    {
        return in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true)
            && $this->money->isPositive($this->remaining($payment));
    }

    /**
     * @throws RefundRejected Ödeme iade edilemezse, tutar kalan tutarı aşarsa ya da sağlayıcı reddederse
     */
    public function refund(Payment $payment, string $amount, RefundReason $reason, bool $revokeEntitlements, ?string $note): Refund
    {
        $refund = DB::transaction(function () use ($payment, $amount, $reason, $revokeEntitlements, $note): Refund {
            [$locked] = PaymentLock::acquire($payment);
            $amount = $this->money->round($amount, $locked->currency->value);

            if (! $this->isRefundable($locked)) {
                throw RefundRejected::because('not_refundable');
            }

            // Sağlayıcılı ödemede referans yoksa iade sağlayıcıya gidemez; kayıt para iade edilmeden başarılı sayılmasın.
            if ($locked->kind !== PaymentKind::Manual && $locked->provider_payment_ref === null) {
                throw RefundRejected::because('provider_reference_missing');
            }

            if (! $this->money->isPositive($amount) || $this->money->compare($amount, $this->remaining($locked)) > 0) {
                throw RefundRejected::because('amount_exceeds_remaining');
            }

            $refund = new Refund;
            $refund->forceFill([
                'payment_id' => $locked->id,
                'order_id' => $locked->order_id,
                'amount' => $amount,
                'currency' => $locked->currency,
                'reason' => $reason,
                'status' => RefundStatus::Pending,
                'revoke_entitlements' => $revokeEntitlements,
                'note' => $note,
            ])->save();

            return $refund;
        });

        return $this->send($payment->refresh(), $refund);
    }

    /**
     * Sonucu belirsiz kalmış (`pending`) iadeyi aynı idempotency anahtarıyla sağlayıcıya yeniden iletir. Yalnız
     * idempotency anahtarını tekilleştiren sürücülerde güvenlidir; diğerlerinde çift iade riski olduğundan yönetici
     * sağlayıcı panelinden doğrular.
     *
     * @return bool Yeniden iletildiyse true
     */
    public function resend(Refund $refund): bool
    {
        $payment = $refund->payment()->first();

        if ($payment === null || $refund->status !== RefundStatus::Pending || $payment->provider_payment_ref === null
            || ! in_array($payment->gateway, self::IDEMPOTENT_GATEWAYS, true)) {
            return false;
        }

        try {
            $this->send($payment, $refund);
        } catch (RuntimeException) {
            // Hata `send` içinde günlüklendi ve satırın durumuna yansıdı; sonraki uzlaştırma turunda yeniden denenir.
        }

        return true;
    }

    /** Sağlayıcıya iletir (havalede iletmez) ve sonucu kayıtlara işler. */
    private function send(Payment $payment, Refund $refund): Refund
    {
        if ($payment->kind === PaymentKind::Manual) {
            $this->settler->settle($payment, 'manual:'.$refund->public_id, $refund->amount, RefundStatus::Succeeded, $refund->public_id);

            return $refund->refresh();
        }

        $providerReference = $payment->provider_payment_ref ?? throw RefundRejected::because('provider_reference_missing');

        try {
            $snapshot = $this->gateways->forKey($payment->gateway)->refund(new RefundRequest(
                $refund->public_id,
                $providerReference,
                $refund->amount,
                $payment->currency->value,
                $refund->reason->value,
            ));
        } catch (GatewayRejected $exception) {
            // Sağlayıcı iadeyi kesin olarak reddetti: para hareketi yok.
            $refund->forceFill(['status' => RefundStatus::Failed, 'processed_at' => CarbonImmutable::now()])->save();

            throw RefundRejected::byProvider($exception->getMessage(), $exception);
        } catch (GatewayUnavailable $exception) {
            // Zaman aşımı/5xx: iade sağlayıcıda gerçekleşmiş olabilir. Satır `pending` kalır (kalan tutardan düşülmeye
            // devam eder, aynı tutar tekrar iade edilemez); sonuç webhook ile ya da uzlaştırma komutuyla netleşir.
            Log::warning('billing.refund_outcome_unknown', ['refund' => $refund->public_id, 'gateway' => $payment->gateway->value]);

            throw RefundRejected::because('refund_unconfirmed', $exception);
        }

        $this->settler->settle($payment, $snapshot->providerRefundReference, $snapshot->amount, $snapshot->status, $refund->public_id);

        return $refund->refresh();
    }
}
