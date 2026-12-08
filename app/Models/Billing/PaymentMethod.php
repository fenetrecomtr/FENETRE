<?php

namespace App\Models\Billing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentMethodStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Customer;
use Database\Factories\Billing\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sağlayıcıda saklanan kayıtlı ödeme yöntemine referans. Kart numarası/CVV bu sistemde ASLA tutulmaz;
 * yalnız sağlayıcı token'ı (şifreli), marka, son dört hane ve son kullanma tarihi bulunur.
 *
 * @property GatewayKey $gateway
 * @property PaymentMethodStatus $status
 * @property bool $is_default
 */
class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    use HasPublicId, LogsModelActivity;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar: sağlayıcı token'ı ve müşteri referansı günlüğe asla girmez. */
    protected static array $activityLogAttributes = ['gateway', 'brand', 'last4', 'exp_month', 'exp_year', 'is_default', 'status'];

    /** @var list<string> */
    protected $hidden = ['provider_method_ref', 'provider_method_hash', 'provider_customer_ref'];

    protected function casts(): array
    {
        return [
            'gateway' => GatewayKey::class,
            'status' => PaymentMethodStatus::class,
            'provider_method_ref' => 'encrypted',
            'is_default' => 'boolean',
        ];
    }

    /** Sağlayıcı token'ının arama/tekillik için kullanılan sabit özeti. */
    public static function hashFor(string $providerMethodRef): string
    {
        return hash('sha256', $providerMethodRef);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
