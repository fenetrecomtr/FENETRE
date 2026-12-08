<?php

use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\BillingPeriod;
use App\Models\Billing\Exceptions\ImmutableRecord;
use App\Models\Billing\Invoice;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Services\Billing\Invoicing\InvoiceService;
use App\Services\Billing\Ledger\LedgerService;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\QuoteItem;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    config(['billing.oss.enabled' => false]);
    BillingFixtures::taxRate('TR', '20.0000');
    $this->plan = BillingFixtures::plan();
    $this->customer = BillingFixtures::customer('TR', '1234567890');
    $this->ledger = app(LedgerService::class);
});

function paidInvoice(): Invoice
{
    $orders = app(OrderService::class);
    $order = $orders->place(new PlaceOrderRequest(test()->customer, 'TRY', BillingPeriod::Monthly, [QuoteItem::plan(test()->plan->id)]));

    return app(InvoiceService::class)->issueForOrder($orders->markPaid($order));
}

it('debits the receivable when an invoice is issued', function () {
    paidInvoice();

    expect($this->ledger->balance($this->customer, 'TRY', LedgerAccount::Receivable))->toBe('1200.0000');
});

it('keeps the ledger balanced through invoice, payment, credit note and refund', function () {
    $invoice = paidInvoice();
    $order = $invoice->order;

    $payment = Payment::factory()->succeeded()->create(['order_id' => $order->id, 'customer_id' => $this->customer->id, 'amount' => '1200.0000']);
    $this->ledger->recordPayment($payment);
    expect($this->ledger->balance($this->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000');

    app(InvoiceService::class)->issueCreditNote($invoice, '300.00');
    expect($this->ledger->balance($this->customer, 'TRY', LedgerAccount::Receivable))->toBe('-300.0000');

    $refund = Refund::factory()->succeeded()->create(['payment_id' => $payment->id, 'order_id' => $order->id, 'amount' => '300.0000']);
    $this->ledger->recordRefund($refund);

    $result = $this->ledger->reconcile($this->customer, 'TRY');

    expect($this->ledger->balance($this->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000')
        ->and($result->isBalanced())->toBeTrue()
        ->and($result->drift)->toBe('0.0000');
});

it('writes each source once so retries cannot double count', function () {
    $invoice = paidInvoice();

    $this->ledger->recordInvoice($invoice);
    $this->ledger->recordInvoice($invoice);

    expect(LedgerEntry::query()->where('customer_id', $this->customer->id)->count())->toBe(1)
        ->and($this->ledger->balance($this->customer, 'TRY', LedgerAccount::Receivable))->toBe('1200.0000');
});

it('keeps balances per currency separate', function () {
    paidInvoice();

    expect($this->ledger->balance($this->customer, 'EUR', LedgerAccount::Receivable))->toBe('0.0000');
});

it('skips zero-value documents', function () {
    expect($this->ledger->issueCredit($this->customer, 'TRY', '0.0000', 'test', 1))->toBeNull();
});

it('issues and applies customer credit and refuses to overdraw it', function () {
    $this->ledger->issueCredit($this->customer, 'TRY', '100.00', 'test', 1);
    $this->ledger->applyCredit($this->customer, 'TRY', '40.00', 'test', 2);

    expect($this->ledger->balance($this->customer, 'TRY', LedgerAccount::CustomerCredit))->toBe('60.0000')
        ->and($this->ledger->balance($this->customer, 'TRY', LedgerAccount::Receivable))->toBe('-40.0000')
        ->and(fn () => $this->ledger->applyCredit($this->customer, 'TRY', '60.01', 'test', 3))->toThrow(InvalidArgumentException::class);
});

it('requires a memo for manual adjustments and records each as a new row', function () {
    expect(fn () => $this->ledger->adjust($this->customer, 'TRY', LedgerAccount::Receivable, LedgerDirection::Debit, '5.00', '  '))->toThrow(InvalidArgumentException::class);

    $this->ledger->adjust($this->customer, 'TRY', LedgerAccount::Receivable, LedgerDirection::Debit, '5.00', 'düzeltme 1');
    $this->ledger->adjust($this->customer, 'TRY', LedgerAccount::Receivable, LedgerDirection::Debit, '5.00', 'düzeltme 2');

    expect($this->ledger->balance($this->customer, 'TRY', LedgerAccount::Receivable))->toBe('10.0000');
});

it('reports drift when the ledger disagrees with the documents', function () {
    paidInvoice();
    $this->ledger->adjust($this->customer, 'TRY', LedgerAccount::Receivable, LedgerDirection::Credit, '7.00', 'elle kayıt');

    $result = $this->ledger->reconcile($this->customer, 'TRY');

    expect($result->isBalanced())->toBeFalse()->and($result->drift)->toBe('-7.0000');
});

it('never lets ledger rows change or disappear', function () {
    $entry = LedgerEntry::factory()->create(['customer_id' => $this->customer->id]);

    expect(fn () => $entry->forceFill(['amount' => '1.0000'])->save())->toThrow(ImmutableRecord::class)
        ->and(fn () => $entry->delete())->toThrow(ImmutableRecord::class);
});
