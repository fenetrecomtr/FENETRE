<?php

namespace App\Services\Billing\Invoicing;

use App\Contracts\Billing\MoneyCalculator;
use App\Contracts\Billing\SellerIdentityProvider;
use App\Enums\Billing\BillingSequenceScope;
use App\Enums\Billing\EDocumentStatus;
use App\Enums\Billing\InvoiceLegalKind;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\TaxTreatment;
use App\Models\Billing\Invoice;
use App\Models\Billing\InvoiceLine;
use App\Models\Billing\Order;
use App\Models\Billing\Refund;
use App\Services\Billing\Ledger\LedgerService;
use App\Services\Billing\Numbering\BillingNumberGenerator;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Fatura ve kredi notu yaşam döngüsü. Numara yalnız kesim anında, kesen işlemin içinde ve aralıksız atanır; kesilmiş
 * belge değişmez (model koruması). Hata düzeltme: ödemesiz faturada `void` (numara yanar, yeniden kullanılmaz),
 * aksi halde kredi notu. Her kesim defteri (`LedgerService`) aynı işlemde günceller.
 */
final class InvoiceService
{
    public function __construct(
        private readonly BillingNumberGenerator $numbers,
        private readonly LedgerService $ledger,
        private readonly SellerIdentityProvider $seller,
        private readonly MoneyCalculator $money,
    ) {}

    /**
     * Siparişten faturayı keser (idempotent: siparişin geçerli faturası varsa o döner). Sipariş yerleştirilmiş
     * (`pending`: yenileme faturası) veya ödenmiş olmalıdır.
     *
     * @throws InvoiceException
     */
    public function issueForOrder(Order $order, ?CarbonInterface $dueAt = null): Invoice
    {
        $allowed = [OrderStatus::Pending, OrderStatus::Paid, OrderStatus::Fulfilled];

        if (! in_array($order->status, $allowed, true)) {
            throw InvoiceException::orderNotInvoiceable($order->status->value);
        }

        return DB::transaction(function () use ($order, $dueAt): Invoice {
            Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $existing = Invoice::query()
                ->where('order_id', $order->id)
                ->where('series', InvoiceSeries::Invoice->value)
                ->where('status', '!=', InvoiceStatus::Void->value)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $invoice = $this->draftFromOrder($order);

            return $this->issue($invoice, $dueAt);
        });
    }

    /** Taslak faturayı kesim durumuna geçirir: numara atar, tarihleri yazar, defteri günceller. */
    public function issue(Invoice $draft, ?CarbonInterface $dueAt = null): Invoice
    {
        if ($draft->status !== InvoiceStatus::Draft) {
            throw InvoiceException::invalidDocument('draft_only');
        }

        return DB::transaction(function () use ($draft, $dueAt): Invoice {
            $issuedAt = CarbonImmutable::now();
            $isCreditNote = $draft->series === InvoiceSeries::CreditNote;

            $draft->forceFill([
                'number' => $this->numbers->next($isCreditNote ? BillingSequenceScope::CreditNote : BillingSequenceScope::Invoice, $issuedAt),
                'status' => InvoiceStatus::Issued,
                'issued_at' => $issuedAt,
                'due_at' => $dueAt ?? $issuedAt->addDays((int) config('billing.invoice_due_days')),
            ])->save();

            $isCreditNote ? $this->ledger->recordCreditNote($draft) : $this->ledger->recordInvoice($draft);

            return $draft;
        });
    }

    /**
     * Faturanın henüz kredilenmemiş (kalan) tutarı: asıl toplam - kesilmiş kredi notları toplamı.
     */
    public function creditableAmount(Invoice $invoice): string
    {
        $credited = $this->money->sum(array_values(
            $invoice->creditNotes()->where('status', InvoiceStatus::Issued->value)->get()->map(fn (Invoice $note): string => $note->total)->all(),
        ));

        return $this->money->subtract($invoice->total, $credited);
    }

    /**
     * Kredi notu keser. Tutar verilmezse kalan tutarın tamamı kredilenir. Tam kredide satırlar asıl faturayı birebir yansıtır;
     * kısmi kredide tutar, satır toplamlarına kuruş kaybı olmadan orantılı dağıtılır.
     *
     * @throws InvoiceException
     */
    public function issueCreditNote(Invoice $invoice, ?string $amount = null, ?Refund $refund = null, ?string $reason = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $amount, $refund, $reason): Invoice {
            $original = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($original->series !== InvoiceSeries::Invoice || ! in_array($original->status, [InvoiceStatus::Issued, InvoiceStatus::Paid], true)) {
                throw InvoiceException::notCreditable('credit_issued_or_paid_only');
            }

            $remaining = $this->creditableAmount($original);
            $credit = $amount === null ? $remaining : $this->money->round($amount, $original->currency->value);

            if (! $this->money->isPositive($credit)) {
                throw InvoiceException::notCreditable('amount_positive');
            }

            if ($this->money->compare($credit, $remaining) > 0) {
                throw InvoiceException::notCreditable('amount_exceeds_remaining');
            }

            $note = $this->draftCreditNote($original, $credit, $remaining, $reason);
            $this->issue($note);

            if ($refund !== null) {
                $refund->forceFill(['credit_note_id' => $note->id, 'invoice_id' => $original->id])->save();
            }

            return $note->refresh();
        });
    }

    /** Faturayı ödenmiş işaretler (tutar kaynağı defterdir; bu yalnız durum işaretidir). */
    public function markPaid(Invoice $invoice, ?CarbonInterface $paidAt = null): Invoice
    {
        $this->discardStoredPdf($invoice);
        $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => $paidAt ?? now()])->save();

        return $invoice;
    }

    /**
     * Faturayı geçersiz kılar. Yalnız kesilmiş, ödemesiz, kredi notu almamış ve resmî e-belgeye bağlanmamış fatura
     * geçersiz kılınabilir; numara kayıtta kalır, defterde ters kayıt yazılır. Aksi halde kredi notu gerekir.
     *
     * @throws InvoiceException
     */
    public function void(Invoice $invoice, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason): Invoice {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            $blocker = match (true) {
                trim($reason) === '' => 'reason_required',
                $locked->series !== InvoiceSeries::Invoice || $locked->status !== InvoiceStatus::Issued => 'void_issued_only',
                $locked->creditNotes()->exists() => 'void_has_credit_notes',
                $this->hasSettledPayment($locked) => 'void_has_payment',
                in_array($locked->e_document_status, [EDocumentStatus::Linked, EDocumentStatus::Sent, EDocumentStatus::Accepted], true) => 'void_legally_linked',
                default => null,
            };

            if ($blocker !== null) {
                throw InvoiceException::notVoidable($blocker);
            }

            $this->discardStoredPdf($locked);
            $locked->forceFill(['status' => InvoiceStatus::Void, 'voided_at' => now(), 'void_reason' => $reason])->save();
            $this->ledger->recordInvoiceVoid($locked);

            return $locked;
        });
    }

    /**
     * Yönetici resmî belgeyi (e-arşiv/e-fatura) kendi sisteminde kesip numarasını bağlar.
     *
     * @throws InvoiceException
     */
    public function linkLegalDocument(Invoice $invoice, InvoiceLegalKind $kind, string $documentNo, ?string $uuid = null, ?int $userId = null): Invoice
    {
        if (! in_array($kind, [InvoiceLegalKind::EArchive, InvoiceLegalKind::EInvoice], true) || trim($documentNo) === '') {
            throw InvoiceException::invalidDocument('legal_details_required');
        }

        // Yalnız kesilmiş satış faturası ve resmî belgesi beklenen (ya da reddedilip yeniden bağlanacak) kayıt bağlanabilir:
        // geçersiz kılınmış fatura, kredi notu, yurt dışı fatura ya da zaten bağlı belge ezilmez.
        $linkable = $invoice->series === InvoiceSeries::Invoice
            && in_array($invoice->status, [InvoiceStatus::Issued, InvoiceStatus::Paid], true)
            && in_array($invoice->e_document_status, [EDocumentStatus::Pending, EDocumentStatus::Rejected], true);

        if (! $linkable) {
            throw InvoiceException::invalidDocument('legal_not_linkable');
        }

        $this->discardStoredPdf($invoice);
        $invoice->forceFill([
            'legal_kind' => $kind,
            'e_document_status' => EDocumentStatus::Linked,
            'e_document_no' => $documentNo,
            'e_document_uuid' => $uuid,
            'e_document_linked_at' => now(),
            'e_document_linked_by' => $userId ?? auth()->id(),
        ])->save();

        return $invoice;
    }

    /**
     * Belgede görünen durum/e-belge numarası değiştiği için saklanan PDF eskir: dosya silinir ve kayıttaki izi temizlenir
     * (`pdf_path`/`pdf_sha256` kesim sonrası yazılabilir alanlardır); PDF bir sonraki istekte güncel durumla yeniden üretilir.
     */
    private function discardStoredPdf(Invoice $invoice): void
    {
        if ($invoice->pdf_path === null) {
            return;
        }

        Storage::disk((string) config('billing.pdf.disk'))->delete($invoice->pdf_path);
        $invoice->forceFill(['pdf_path' => null, 'pdf_sha256' => null]);
    }

    private function hasSettledPayment(Invoice $invoice): bool
    {
        return $invoice->payments()
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value, PaymentStatus::Refunded->value, PaymentStatus::Disputed->value])
            ->exists();
    }

    /** Siparişin anlık görüntüsünü, satıcı kimliğini ve kalemlerini taslak faturaya kopyalar. */
    private function draftFromOrder(Order $order): Invoice
    {
        $seller = $this->seller->identity();
        [$legalKind, $eDocument] = $this->legalKindFor($order->tax_treatment);

        $invoice = new Invoice;
        $invoice->forceFill([
            'series' => InvoiceSeries::Invoice,
            'status' => InvoiceStatus::Draft,
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
            'subscription_id' => $order->subscription_id,
            'currency' => $order->currency,
            'subtotal' => $order->subtotal,
            'discount_total' => $order->discount_total,
            'tax_total' => $order->tax_total,
            'total' => $order->total,
            'tax_treatment' => $order->tax_treatment,
            'tax_rate' => $order->tax_rate,
            'tax_note_key' => $order->tax_note_key,
            'bill_name' => $order->bill_name,
            'bill_tax_office' => $order->bill_tax_office,
            'bill_tax_id_type' => $order->bill_tax_id_type,
            'bill_tax_id' => $order->bill_tax_id,
            'bill_country' => $order->bill_country,
            'bill_city' => $order->bill_city,
            'bill_postal_code' => $order->bill_postal_code,
            'bill_address' => $order->bill_address,
            'bill_email' => $order->bill_email,
            'seller_name' => $seller->name,
            'seller_tax_office' => $seller->taxOffice,
            'seller_tax_id' => $seller->taxId,
            'seller_address' => $seller->address,
            'seller_email' => $seller->email,
            'seller_phone' => $seller->phone,
            'locale' => $order->locale,
            'legal_kind' => $legalKind,
            'e_document_status' => $eDocument,
        ])->save();

        foreach ($order->items as $item) {
            (new InvoiceLine)->forceFill([
                'invoice_id' => $invoice->id,
                'order_item_id' => $item->id,
                'description' => $item->description,
                'billing_period' => $item->billing_period,
                'period_start' => $item->period_start?->toDateString(),
                'period_end' => $item->period_end?->toDateString(),
                'quantity' => $item->quantity,
                'unit_amount' => $item->unit_amount,
                'discount_amount' => $item->discount_amount,
                'net_amount' => $item->net_amount,
                'tax_rate' => $item->tax_rate,
                'tax_amount' => $item->tax_amount,
                'total' => $item->total,
                'sort_order' => $item->sort_order,
            ])->save();
        }

        return $invoice;
    }

    /** Kredi notu taslağı: asıl faturanın anlık görüntüsü + tutara göre türetilen satırlar. */
    private function draftCreditNote(Invoice $original, string $credit, string $remaining, ?string $reason): Invoice
    {
        $original->loadMissing('lines');
        $currency = $original->currency->value;

        $note = $original->replicate([
            'public_id', 'number', 'status', 'issued_at', 'due_at', 'paid_at', 'voided_at', 'void_reason', 'pdf_path', 'pdf_sha256',
            'e_document_status', 'e_document_no', 'e_document_uuid', 'e_document_linked_at', 'e_document_linked_by', 'created_at', 'updated_at',
            'created_by', 'updated_by',
        ])->unsetRelations();

        // Tam kredi (asıl fatura hiç kredilenmemiş ve tamamı kredileniyor): satırlar birebir yansır.
        $isFull = $this->money->compare($credit, $original->total) === 0;
        $rows = $isFull ? $this->mirrorRows($original) : $this->proportionalRows($original, $credit, $currency);

        $note->forceFill([
            'series' => InvoiceSeries::CreditNote,
            'status' => InvoiceStatus::Draft,
            'original_invoice_id' => $original->id,
            'order_id' => $original->order_id,
            'subtotal' => $this->money->sum(array_column($rows, 'gross')),
            'discount_total' => $this->money->sum(array_column($rows, 'discount')),
            'tax_total' => $this->money->sum(array_column($rows, 'tax')),
            'total' => $credit,
            'notes' => $reason,
            'e_document_status' => $original->e_document_status === EDocumentStatus::NotRequired ? EDocumentStatus::NotRequired : EDocumentStatus::Pending,
        ])->save();

        foreach ($rows as $index => $row) {
            (new InvoiceLine)->forceFill([
                'invoice_id' => $note->id,
                'description' => $row['description'],
                'billing_period' => $row['billing_period'],
                'period_start' => $row['period_start'],
                'period_end' => $row['period_end'],
                'quantity' => 1,
                'unit_amount' => $row['gross'],
                'discount_amount' => $row['discount'],
                'net_amount' => $row['net'],
                'tax_rate' => $row['tax_rate'],
                'tax_amount' => $row['tax'],
                'total' => $row['total'],
                'sort_order' => $index,
            ])->save();
        }

        return $note;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mirrorRows(Invoice $original): array
    {
        return array_values($original->lines->map(fn (InvoiceLine $line): array => [
            'description' => $line->description,
            'billing_period' => $line->billing_period,
            'period_start' => $line->period_start?->toDateString(),
            'period_end' => $line->period_end?->toDateString(),
            'gross' => $this->money->add($line->net_amount, $line->discount_amount),
            'discount' => $line->discount_amount,
            'net' => $line->net_amount,
            'tax_rate' => $line->tax_rate,
            'tax' => $line->tax_amount,
            'total' => $line->total,
        ])->all());
    }

    /**
     * Kısmi kredi: kredi tutarı satır toplamlarına orantılı dağıtılır; her satırın vergisi satır toplamının içindeki
     * vergi payıdır (oran grubuna göre), net = toplam - vergi. Satır toplamlarının toplamı tam olarak kredi tutarıdır.
     *
     * @return list<array<string, mixed>>
     */
    private function proportionalRows(Invoice $original, string $credit, string $currency): array
    {
        $lines = $original->lines->values();
        $shares = $this->money->allocate($credit, array_values($lines->map(fn (InvoiceLine $line): string => $line->total)->all()), $currency);

        return array_values($lines->map(function (InvoiceLine $line, int $index) use ($shares, $currency): array {
            $total = $shares[$index];
            $tax = $this->money->isZero($line->tax_rate)
                ? $this->money->round('0', $currency)
                : $this->money->percentOf($total, (string) $this->taxShare($line->tax_rate), $currency);
            $net = $this->money->subtract($total, $tax);

            return [
                'description' => $line->description,
                'billing_period' => $line->billing_period,
                'period_start' => $line->period_start?->toDateString(),
                'period_end' => $line->period_end?->toDateString(),
                'gross' => $net,
                'discount' => $this->money->round('0', $currency),
                'net' => $net,
                'tax_rate' => $line->tax_rate,
                'tax' => $tax,
                'total' => $total,
            ];
        })->all());
    }

    /** Vergi dahil toplamdaki vergi payı yüzdesi: `oran / (100 + oran) × 100`. */
    private function taxShare(string $rate): string
    {
        return (string) BigDecimal::of($rate)->multipliedBy(100)->dividedBy(BigDecimal::of($rate)->plus(100), 12, RoundingMode::HalfUp);
    }

    /**
     * Vergi muamelesine göre belgenin yasal niteliği (§9.1): yurt içi alıcıya v1'de bilgilendirme belgesi (resmî belge
     * ayrıca bağlanır); yurt dışı/ters vergi/ihracatta yabancı fatura, e-belge gerekmez.
     *
     * @return array{0: InvoiceLegalKind, 1: EDocumentStatus}
     */
    private function legalKindFor(?TaxTreatment $treatment): array
    {
        return match ($treatment) {
            TaxTreatment::ReverseCharge, TaxTreatment::OssDestination, TaxTreatment::ExportExempt => [InvoiceLegalKind::ForeignInvoice, EDocumentStatus::NotRequired],
            default => [InvoiceLegalKind::InformationalReceipt, EDocumentStatus::Pending],
        };
    }
}
