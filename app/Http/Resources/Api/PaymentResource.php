<?php

namespace App\Http\Resources\Api;

use App\Models\Billing\Payment;
use Illuminate\Http\Request;

/**
 * Ödeme (salt okunur). Tutarlar kayan noktalı sayı DEĞİL, ondalık DİZEdir (`"1250.0000"`); sağlayıcı oturum/ödeme
 * referansları, kart verisi (marka ve son 4 hane hariç) ve iç inceleme notları dışarı çıkmaz.
 *
 * @property Payment $resource
 */
class PaymentResource extends ApiResource
{
    public static function schema(): array
    {
        return [
            'id' => ['type' => 'string', 'description' => 'Public identifier (ULID).'],
            'customer_id' => ['type' => ['string', 'null'], 'description' => 'Public identifier of the customer.'],
            'order_id' => ['type' => ['string', 'null'], 'description' => 'Public identifier of the order.'],
            'invoice_id' => ['type' => ['string', 'null'], 'description' => 'Public identifier of the invoice.'],
            'kind' => ['type' => 'string'],
            'status' => ['type' => 'string'],
            'gateway' => ['type' => 'string'],
            'amount' => ['type' => 'string', 'pattern' => '^-?\\d+\\.\\d{4}$', 'description' => 'Decimal string, never a float.'],
            'currency' => ['type' => 'string', 'minLength' => 3, 'maxLength' => 3],
            'fee_amount' => ['type' => ['string', 'null'], 'description' => 'Decimal string.'],
            'failure_code' => ['type' => ['string', 'null']],
            'card_brand' => ['type' => ['string', 'null']],
            'card_last4' => ['type' => ['string', 'null']],
            'paid_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'created_at' => ['type' => 'string', 'format' => 'date-time'],
            'updated_at' => ['type' => 'string', 'format' => 'date-time'],
        ];
    }

    protected function fields(Request $request): array
    {
        $payment = $this->resource;

        return [
            'id' => $payment->public_id,
            'customer_id' => $payment->customer?->public_id,
            'order_id' => $payment->order?->public_id,
            'invoice_id' => $payment->invoice?->public_id,
            'kind' => $payment->kind->value,
            'status' => $payment->status->value,
            'gateway' => $payment->gateway->value,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency->value,
            'fee_amount' => $payment->fee_amount === null ? null : (string) $payment->fee_amount,
            'failure_code' => $payment->failure_code,
            'card_brand' => $payment->card_brand,
            'card_last4' => $payment->card_last4,
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'created_at' => $payment->created_at?->toIso8601String(),
            'updated_at' => $payment->updated_at?->toIso8601String(),
        ];
    }
}
