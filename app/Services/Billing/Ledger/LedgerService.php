<?php

namespace App\Services\Billing\Ledger;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\BillingSequenceScope;
use App\Enums\Billing\DisputeStatus;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\Billing\LedgerEntryType;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Models\Billing\Invoice;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentDispute;
use App\Models\Billing\Refund;
use App\Models\Customer;
use App\Services\Billing\Numbering\BillingNumberGenerator;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cari defter: SALT-EKLEME, bakiye sütunu yok (bakiye SUM ile türetilir).
 *
 * Her kayıt `(olay türü, kaynak türü, kaynak kimliği, hesap)` ile tekildir; aynı olay ikinci kez yazılırsa mevcut satır
 * döner (idempotent yeniden deneme). Alacak hesabı (`receivable`): borç - alacak = müşterinin borcu (pozitif borçlu).
 * Müşteri kredisi (`customer_credit`): alacak - borç = kullanılabilir kredi.
 */
final class LedgerService
{
    /** Ödemesi alınmış sayılan (defterde alacağı kapatmış) ödeme durumları. */
    private const SETTLED_PAYMENT_STATUSES = [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded, PaymentStatus::Disputed];

    public function __construct(
        private readonly MoneyCalculator $money,
        private readonly BillingNumberGenerator $numbers,
    ) {}

    /** Fatura kesimi: müşteri borçlanır. Sıfır tutarlı belge defter satırı üretmez. */
    public function recordInvoice(Invoice $invoice): ?LedgerEntry
    {
        return $this->write($invoice->customer_id, $invoice->currency->value, LedgerAccount::Receivable, LedgerDirection::Debit, LedgerEntryType::Invoice, $invoice->total, 'invoice', $invoice->id, $invoice->issued_at ?? now(), $invoice->number);
    }

    /** Kredi notu kesimi: müşterinin borcu azalır. */
    public function recordCreditNote(Invoice $creditNote): ?LedgerEntry
    {
        return $this->write($creditNote->customer_id, $creditNote->currency->value, LedgerAccount::Receivable, LedgerDirection::Credit, LedgerEntryType::CreditNote, $creditNote->total, 'invoice', $creditNote->id, $creditNote->issued_at ?? now(), $creditNote->number);
    }

    /** Geçersiz kılınan (void) ödemesiz faturanın borcunu sıfırlayan ters kayıt. */
    public function recordInvoiceVoid(Invoice $invoice): ?LedgerEntry
    {
        return $this->write($invoice->customer_id, $invoice->currency->value, LedgerAccount::Receivable, LedgerDirection::Credit, LedgerEntryType::Adjustment, $invoice->total, 'invoice_void', $invoice->id, $invoice->voided_at ?? now(), $invoice->number);
    }

    /** Başarılı ödeme: müşterinin borcu azalır. */
    public function recordPayment(Payment $payment): ?LedgerEntry
    {
        return $this->write($payment->customer_id, $payment->currency->value, LedgerAccount::Receivable, LedgerDirection::Credit, LedgerEntryType::Payment, $payment->amount, 'payment', $payment->id, $payment->paid_at ?? now(), null);
    }

    /** Başarılı iade (nakit müşteriye döner): kredi notuyla azalan borç yeniden dengelenir. */
    public function recordRefund(Refund $refund): ?LedgerEntry
    {
        return $this->write($refund->order->customer_id, $refund->currency->value, LedgerAccount::Receivable, LedgerDirection::Debit, LedgerEntryType::Refund, $refund->amount, 'refund', $refund->id, $refund->processed_at ?? now(), null);
    }

    /** Kaybedilen itiraz (chargeback): tutar müşteriden geri borç yazılır. */
    public function recordChargeback(PaymentDispute $dispute): ?LedgerEntry
    {
        return $this->write($dispute->payment->customer_id, $dispute->currency->value, LedgerAccount::Receivable, LedgerDirection::Debit, LedgerEntryType::Chargeback, $dispute->amount, 'payment_dispute', $dispute->id, $dispute->closed_at ?? now(), null);
    }

    /** Kaybedilmiş itirazın lehe sonuçlanması: chargeback borcu ters kayıtla kapatılır. */
    public function recordChargebackReversal(PaymentDispute $dispute): ?LedgerEntry
    {
        return $this->write($dispute->payment->customer_id, $dispute->currency->value, LedgerAccount::Receivable, LedgerDirection::Credit, LedgerEntryType::ChargebackReversal, $dispute->amount, 'payment_dispute', $dispute->id, $dispute->closed_at ?? now(), null);
    }

    /** İade tutarının müşteri kredisine yazılması (nakit dönmez). */
    public function issueCredit(Customer $customer, string $currency, string $amount, string $sourceType, int $sourceId, ?string $memo = null): ?LedgerEntry
    {
        return $this->write($customer->id, $currency, LedgerAccount::CustomerCredit, LedgerDirection::Credit, LedgerEntryType::CreditIssued, $amount, $sourceType, $sourceId, now(), $memo);
    }

    /**
     * Müşteri kredisini alacağa mahsup eder: kredi hesabı borçlanır, alacak hesabı alacaklanır. Kredi bakiyesi yetersizse reddedilir.
     *
     * @throws InvalidArgumentException
     */
    public function applyCredit(Customer $customer, string $currency, string $amount, string $sourceType, int $sourceId, ?string $memo = null): void
    {
        DB::transaction(function () use ($customer, $currency, $amount, $sourceType, $sourceId, $memo): void {
            // Müşteri satırı kilitlenir: eşzamanlı iki mahsup aynı bakiyeyi görüp krediyi iki kez harcayamasın.
            Customer::query()->whereKey($customer->id)->lockForUpdate()->first();

            if ($this->money->compare($this->balance($customer, $currency, LedgerAccount::CustomerCredit), $amount) < 0) {
                throw new InvalidArgumentException('Müşteri kredisi bakiyesi yetersiz.');
            }

            $this->write($customer->id, $currency, LedgerAccount::CustomerCredit, LedgerDirection::Debit, LedgerEntryType::CreditApplied, $amount, $sourceType, $sourceId, now(), $memo);
            $this->write($customer->id, $currency, LedgerAccount::Receivable, LedgerDirection::Credit, LedgerEntryType::CreditApplied, $amount, $sourceType, $sourceId, now(), $memo);
        });
    }

    /**
     * Elle düzeltme: zorunlu açıklamalı ve yetkili kullanıcı kimliğiyle yazılan yeni satır (geçmiş satır asla değişmez).
     *
     * @throws InvalidArgumentException Açıklama boşsa
     */
    public function adjust(Customer $customer, string $currency, LedgerAccount $account, LedgerDirection $direction, string $amount, string $memo, ?int $userId = null): ?LedgerEntry
    {
        if (trim($memo) === '') {
            throw new InvalidArgumentException('Elle düzeltme için açıklama zorunludur.');
        }

        return DB::transaction(function () use ($customer, $currency, $account, $direction, $amount, $memo, $userId): ?LedgerEntry {
            $sourceId = $this->numbers->nextSequence(BillingSequenceScope::LedgerAdjustment);

            return $this->write($customer->id, $currency, $account, $direction, LedgerEntryType::Adjustment, $amount, 'adjustment', $sourceId, now(), $memo, $userId);
        });
    }

    /**
     * Müşterinin para birimi başına hesap bakiyesi (SUM): alacak hesabında borç - alacak (pozitif = müşteri borçlu),
     * müşteri kredisinde alacak - borç (pozitif = kullanılabilir kredi).
     */
    public function balance(Customer|int $customer, string $currency, LedgerAccount $account): string
    {
        $debit = $this->sum($customer, $currency, $account, LedgerDirection::Debit);
        $credit = $this->sum($customer, $currency, $account, LedgerDirection::Credit);

        return $account === LedgerAccount::Receivable
            ? $this->money->subtract($debit, $credit)
            : $this->money->subtract($credit, $debit);
    }

    /**
     * Defterdeki alacak bakiyesini belgelerden (fatura, kredi notu, ödeme, iade, kaybedilen itiraz) hesaplanan beklenen
     * alacakla karşılaştırır. Otomatik düzeltme YAPILMAZ; sapma yalnızca raporlanır.
     */
    public function reconcile(Customer $customer, string $currency): ReconcileResult
    {
        $invoices = $this->sumDocuments(Invoice::query()
            ->where('customer_id', $customer->id)->where('currency', $currency)
            ->where('series', InvoiceSeries::Invoice->value)
            ->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::Paid->value]));

        $creditNotes = $this->sumDocuments(Invoice::query()
            ->where('customer_id', $customer->id)->where('currency', $currency)
            ->where('series', InvoiceSeries::CreditNote->value)
            ->where('status', InvoiceStatus::Issued->value));

        $payments = $this->sumDocuments(Payment::query()
            ->where('customer_id', $customer->id)->where('currency', $currency)
            ->whereIn('status', array_map(fn (PaymentStatus $status): string => $status->value, self::SETTLED_PAYMENT_STATUSES)), 'amount');

        $refunds = $this->sumDocuments(Refund::query()
            ->where('currency', $currency)->where('status', RefundStatus::Succeeded->value)
            ->whereHas('order', fn ($order) => $order->where('customer_id', $customer->id)), 'amount');

        $chargebacks = $this->sumDocuments(PaymentDispute::query()
            ->where('currency', $currency)->where('status', DisputeStatus::Lost->value)
            ->whereHas('payment', fn ($payment) => $payment->where('customer_id', $customer->id)), 'amount');

        $expected = $this->money->add($this->money->subtract($this->money->subtract($invoices, $creditNotes), $payments), $this->money->add($refunds, $chargebacks));
        $actual = $this->balance($customer, $currency, LedgerAccount::Receivable);

        return new ReconcileResult($expected, $actual, $this->money->subtract($actual, $expected));
    }

    /** Tek defter satırını idempotent yazar; sıfır/negatif tutarda satır oluşturmaz. */
    private function write(
        int $customerId,
        string $currency,
        LedgerAccount $account,
        LedgerDirection $direction,
        LedgerEntryType $type,
        string $amount,
        string $sourceType,
        int $sourceId,
        CarbonInterface $occurredAt,
        ?string $memo,
        ?int $createdBy = null,
    ): ?LedgerEntry {
        if (! $this->money->isPositive($amount)) {
            return null;
        }

        $key = ['entry_type' => $type->value, 'source_type' => $sourceType, 'source_id' => $sourceId, 'account' => $account->value];
        $existing = LedgerEntry::query()->where($key)->first();

        if ($existing !== null) {
            return $existing;
        }

        $entry = new LedgerEntry;
        $entry->forceFill($key + [
            'customer_id' => $customerId,
            'currency' => $currency,
            'direction' => $direction,
            'amount' => $amount,
            'occurred_at' => $occurredAt,
            'memo' => $memo === null ? null : mb_substr($memo, 0, 255),
            'created_by' => $createdBy ?? auth()->id(),
        ]);

        try {
            DB::transaction(fn () => $entry->save());
        } catch (UniqueConstraintViolationException) {
            // Aynı olay eşzamanlı yazıldı: kazanan satır döndürülür.
            return LedgerEntry::query()->where($key)->firstOrFail();
        }

        return $entry;
    }

    private function sum(Customer|int $customer, string $currency, LedgerAccount $account, LedgerDirection $direction): string
    {
        $total = LedgerEntry::query()
            ->where('customer_id', $customer instanceof Customer ? $customer->id : $customer)
            ->where('currency', $currency)
            ->where('account', $account->value)
            ->where('direction', $direction->value)
            ->sum('amount');

        return $this->money->round((string) $total, $currency);
    }

    /**
     * Belge sorgusunun tutar toplamı.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    private function sumDocuments(Builder $query, string $column = 'total'): string
    {
        return $this->money->add('0', (string) $query->sum($column));
    }
}
