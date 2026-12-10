<?php

namespace App\Services\Billing\Portal;

use App\Enums\Billing\PaymentMethodStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\Licensing\ActivationStatus;
use App\Models\Billing\Invoice;
use App\Models\Billing\PaymentMethod;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Models\License;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Portal sayfalarının yalnız İSTEK SAHİBİ müşteriye ait verisi. Her sorgu `customer_id` ile kapsamlıdır; başka
 * müşterinin kaydı bu sınıf üzerinden hiçbir yoldan okunamaz.
 */
final class PortalOverview
{
    /** Ana sayfada gösterilen son fatura sayısı. */
    private const RECENT_INVOICES = 5;

    /** @return Collection<int, Subscription> */
    public function subscriptions(Customer $customer): Collection
    {
        return Subscription::query()
            ->where('customer_id', $customer->id)
            ->with(['items.plan', 'items.module', 'defaultPaymentMethod'])
            // `FIELD` bilinmeyen durum için 0 döndürür; öncelik (Active > PastDue > Trialing > Unpaid) için liste TERS verilir.
            ->orderByRaw('FIELD(status, ?, ?, ?, ?) DESC', [
                SubscriptionStatus::Unpaid->value, SubscriptionStatus::Trialing->value, SubscriptionStatus::PastDue->value, SubscriptionStatus::Active->value,
            ])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Müşterinin lisansları (salt okunur): plan ve etkin alan adı bağları (kurulum bilgisiyle) birlikte yüklenir.
     * Lisans yönetimi (üretme, askıya alma, alan adı bağını kaldırma) yalnız panelde yapılır; portal yalnız gösterir.
     *
     * @return Collection<int, License>
     */
    public function licenses(Customer $customer): Collection
    {
        return License::query()
            ->where('customer_id', $customer->id)
            ->with([
                'plan.modules',
                'modules.module',
                'activations' => fn ($query) => $query
                    ->where('status', ActivationStatus::Active->value)
                    ->with('installation')
                    ->orderByDesc('last_seen_at'),
            ])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();
    }

    /** @return Collection<int, Invoice> */
    public function invoices(Customer $customer, ?int $limit = null, int $offset = 0): Collection
    {
        return $this->issuedInvoices($customer)
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->when($limit !== null, fn (Builder $query) => $query->offset($offset)->limit($limit))
            ->get();
    }

    public function invoiceCount(Customer $customer): int
    {
        return $this->issuedInvoices($customer)->count();
    }

    /** @return Collection<int, Invoice> */
    public function recentInvoices(Customer $customer): Collection
    {
        return $this->invoices($customer, self::RECENT_INVOICES);
    }

    /** @return Collection<int, PaymentMethod> */
    public function paymentMethods(Customer $customer): Collection
    {
        return PaymentMethod::query()
            ->where('customer_id', $customer->id)
            ->where('status', PaymentMethodStatus::Active->value)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }

    /** Müşterinin kendi faturası; başkasına aitse veya numarasız taslaksa null (404'e çevrilir). */
    public function invoice(Customer $customer, string $publicId): ?Invoice
    {
        return Invoice::query()
            ->where('customer_id', $customer->id)
            ->where('public_id', $publicId)
            ->whereNotNull('number')
            ->first();
    }

    /** Müşterinin kendi aboneliği; başkasına aitse null. */
    public function subscription(Customer $customer, string $publicId): ?Subscription
    {
        return Subscription::query()
            ->where('customer_id', $customer->id)
            ->where('public_id', $publicId)
            ->first();
    }

    /** @return Builder<Invoice> */
    private function issuedInvoices(Customer $customer): Builder
    {
        return Invoice::query()->where('customer_id', $customer->id)->whereNotNull('number');
    }
}
