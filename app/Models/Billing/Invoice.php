<?php

namespace App\Models\Billing;

use App\Enums\Billing\EDocumentStatus;
use App\Enums\Billing\InvoiceLegalKind;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\TaxIdType;
use App\Enums\Billing\TaxTreatment;
use App\Enums\Currency;
use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Billing\Exceptions\ImmutableRecord;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Customer;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fatura veya kredi notu. Numara yalnız kesim anında atanır. Kesilmiş (`issued`) belgenin tutar, müşteri, satır,
 * numara ve anlık görüntü alanları DEĞİŞMEZ; izinli geçişler issued -> paid, issued -> void ve e-belge/PDF bağlantı alanlarıdır.
 *
 * @property InvoiceSeries $series
 * @property InvoiceStatus $status
 * @property Currency $currency
 * @property TaxTreatment|null $tax_treatment
 * @property TaxIdType|null $bill_tax_id_type
 * @property InvoiceLegalKind $legal_kind
 * @property EDocumentStatus $e_document_status
 * @property string $subtotal
 * @property string $discount_total
 * @property string $tax_total
 * @property string $total
 * @property CarbonImmutable|null $issued_at
 * @property CarbonImmutable|null $due_at
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $voided_at
 * @property CarbonImmutable|null $e_document_linked_at
 */
class Invoice extends Model
{
    use GuardsColumns, HasPublicId, LogsModelActivity, PreventsDeletion, TracksAuthors;

    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /** Kesildikten sonra da yazılabilen alanlar: durum geçişi, ödeme/iptal izi, e-belge ve PDF bağlantısı. */
    private const POST_ISSUE_WRITABLE = [
        'status', 'paid_at', 'voided_at', 'void_reason', 'legal_kind', 'e_document_status', 'e_document_no', 'e_document_uuid',
        'e_document_linked_at', 'e_document_linked_by', 'pdf_path', 'pdf_sha256', 'notes', 'updated_at', 'updated_by',
    ];

    /** @var array<string, list<InvoiceStatus>> Kesim sonrası izinli durum geçişleri. */
    private const TRANSITIONS = [
        'draft' => [InvoiceStatus::Issued, InvoiceStatus::Void],
        'issued' => [InvoiceStatus::Paid, InvoiceStatus::Void],
        'paid' => [],
        'void' => [],
    ];

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['number', 'series', 'status', 'currency', 'subtotal', 'discount_total', 'tax_total', 'total', 'tax_treatment', 'legal_kind', 'e_document_status', 'e_document_no', 'issued_at', 'paid_at', 'voided_at', 'void_reason'];

    protected static function booted(): void
    {
        static::updating(function (self $invoice): void {
            if (! $invoice->isDirty('status')) {
                return;
            }

            $from = $invoice->getOriginal('status');
            $allowed = self::TRANSITIONS[$from instanceof InvoiceStatus ? $from->value : (string) $from] ?? [];

            if (! in_array($invoice->status, $allowed, true)) {
                throw ImmutableRecord::columns($invoice, ['status']);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'series' => InvoiceSeries::class,
            'status' => InvoiceStatus::class,
            'currency' => Currency::class,
            'tax_treatment' => TaxTreatment::class,
            'bill_tax_id_type' => TaxIdType::class,
            'legal_kind' => InvoiceLegalKind::class,
            'e_document_status' => EDocumentStatus::class,
            'subtotal' => 'decimal:4',
            'discount_total' => 'decimal:4',
            'tax_total' => 'decimal:4',
            'total' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'issued_at' => 'immutable_datetime',
            'due_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'voided_at' => 'immutable_datetime',
            'e_document_linked_at' => 'immutable_datetime',
        ];
    }

    /**
     * Taslak serbesttir; kesilmiş belgede izinli alanlar dışındaki her sütun kilitlidir.
     *
     * @return list<string>
     */
    protected function lockedColumns(): array
    {
        $original = $this->getOriginal('status');

        if ($original === InvoiceStatus::Draft || $original === InvoiceStatus::Draft->value) {
            return [];
        }

        return array_values(array_diff(array_keys($this->getAttributes()), self::POST_ISSUE_WRITABLE));
    }

    /** Belge tutarı para değer nesnesi olarak (float kullanılmaz). */
    public function money(): Money
    {
        return new Money($this->total, $this->currency->value);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Kredi notunun bağlı olduğu asıl fatura.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function originalInvoice(): BelongsTo
    {
        return $this->belongsTo(self::class, 'original_invoice_id');
    }

    /**
     * Bu faturaya kesilmiş kredi notları.
     *
     * @return HasMany<Invoice, $this>
     */
    public function creditNotes(): HasMany
    {
        return $this->hasMany(self::class, 'original_invoice_id');
    }

    /** @return HasMany<InvoiceLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('sort_order');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
