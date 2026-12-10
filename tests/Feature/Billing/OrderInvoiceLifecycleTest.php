<?php

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\InvoiceLegalKind;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\Coupon;
use App\Models\Billing\Exceptions\ImmutableRecord;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Services\Billing\Invoicing\InvoiceException;
use App\Services\Billing\Invoicing\InvoiceService;
use App\Services\Billing\Orders\InvalidTransition;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\QuoteItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    config(['billing.oss.enabled' => false, 'billing.order_ttl_minutes' => 60]);
    BillingFixtures::taxRate('TR', '20.0000');
    $this->plan = BillingFixtures::plan();
    $this->customer = BillingFixtures::customer('TR', '1234567890');
    $this->orders = app(OrderService::class);
    $this->invoices = app(InvoiceService::class);
});

function placeOrder(?string $coupon = null): Order
{
    return test()->orders->place(new PlaceOrderRequest(
        test()->customer, 'TRY', BillingPeriod::Monthly, [QuoteItem::plan(test()->plan->id)], couponCode: $coupon,
    ));
}

it('places an order with server-side prices, a number and an expiry', function () {
    $order = placeOrder();

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->number)->toStartWith('ORD-'.now()->year.'-')
        ->and($order->subtotal)->toBe('1000.0000')
        ->and($order->tax_total)->toBe('200.0000')
        ->and($order->total)->toBe('1200.0000')
        ->and($order->items)->toHaveCount(1)
        ->and($order->expires_at->isFuture())->toBeTrue();
});

it('locks pricing columns once the order leaves the cart', function () {
    $order = placeOrder();

    expect(fn () => $order->forceFill(['total' => '1.0000'])->save())->toThrow(ImmutableRecord::class);
});

it('walks the happy path and rejects illegal transitions', function () {
    $order = $this->orders->markPaid(placeOrder());

    expect($order->status)->toBe(OrderStatus::Paid)->and($order->paid_at)->not->toBeNull();

    $order = $this->orders->markFulfilled($order);

    expect($order->status)->toBe(OrderStatus::Fulfilled)
        ->and(fn () => $this->orders->cancel($order, 'sonradan'))->toThrow(InvalidTransition::class);
});

it('cancels an unpaid order and releases the coupon', function () {
    Coupon::factory()->create(['code' => 'TEKKULLANIM', 'max_redemptions' => 1, 'max_per_customer' => 1]);

    $order = placeOrder('TEKKULLANIM');
    expect($order->coupon_id)->not->toBeNull();

    $this->orders->cancel($order, 'vazgeçti');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(placeOrder('TEKKULLANIM')->coupon_id)->not->toBeNull();
});

it('releases the coupon when an unpaid order expires', function () {
    Coupon::factory()->create(['code' => 'TEKKULLANIM', 'max_redemptions' => 1, 'max_per_customer' => 1]);

    $order = placeOrder('TEKKULLANIM');
    DB::table('orders')->where('id', $order->id)->update(['expires_at' => now()->subMinute()]);

    expect($this->orders->expireDue())->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::Expired)
        ->and(placeOrder('TEKKULLANIM')->coupon_id)->not->toBeNull();
});

it('expires only overdue pending orders', function () {
    $overdue = placeOrder();
    $fresh = placeOrder();
    DB::table('orders')->where('id', $overdue->id)->update(['expires_at' => now()->subMinute()]);

    expect($this->orders->expireDue())->toBe(1)
        ->and($overdue->fresh()->status)->toBe(OrderStatus::Expired)
        ->and($fresh->fresh()->status)->toBe(OrderStatus::Pending);
});

it('never expires an order that was paid after it was read', function () {
    $stale = placeOrder();
    DB::table('orders')->where('id', $stale->id)->update(['status' => OrderStatus::Paid->value, 'paid_at' => now()]);

    expect(fn () => $this->orders->expire($stale))->toThrow(InvalidTransition::class)
        ->and($stale->fresh()->status)->toBe(OrderStatus::Paid);
});

it('issues a numbered invoice with lines that add up to the order, once', function () {
    $order = $this->orders->markPaid(placeOrder());

    $invoice = $this->invoices->issueForOrder($order);
    $again = $this->invoices->issueForOrder($order);

    expect($invoice->number)->toBe('INV-'.now()->year.'-000001')
        ->and($invoice->status)->toBe(InvoiceStatus::Issued)
        ->and($invoice->series)->toBe(InvoiceSeries::Invoice)
        ->and($invoice->total)->toBe('1200.0000')
        ->and($invoice->lines)->toHaveCount(1)
        ->and($invoice->lines->first()->total)->toBe('1200.0000')
        ->and($again->is($invoice))->toBeTrue();
});

it('freezes issued invoices against edits and deletion', function () {
    $invoice = $this->invoices->issueForOrder($this->orders->markPaid(placeOrder()));

    expect(fn () => $invoice->forceFill(['total' => '1.0000'])->save())->toThrow(ImmutableRecord::class)
        ->and(fn () => $invoice->delete())->toThrow(ImmutableRecord::class)
        ->and(fn () => $invoice->lines->first()->forceFill(['total' => '1.0000'])->save())->toThrow(ImmutableRecord::class);
});

it('issues partial and full credit notes whose totals never exceed the invoice', function () {
    $invoice = $this->invoices->issueForOrder($this->orders->markPaid(placeOrder()));

    $partial = $this->invoices->issueCreditNote($invoice, '600.00');

    expect($partial->series)->toBe(InvoiceSeries::CreditNote)
        ->and($partial->number)->toBe('CRN-'.now()->year.'-000001')
        ->and($partial->total)->toBe('600.0000')
        ->and($partial->subtotal)->toBe('500.0000')
        ->and($partial->tax_total)->toBe('100.0000')
        ->and($this->invoices->creditableAmount($invoice))->toBe('600.0000');

    $rest = $this->invoices->issueCreditNote($invoice);

    expect($rest->total)->toBe('600.0000')
        ->and($this->invoices->creditableAmount($invoice))->toBe('0.0000')
        ->and(fn () => $this->invoices->issueCreditNote($invoice, '0.01'))->toThrow(InvoiceException::class);
});

it('keeps credit-note tax consistent under odd amounts', function () {
    $invoice = $this->invoices->issueForOrder($this->orders->markPaid(placeOrder()));

    $note = $this->invoices->issueCreditNote($invoice, '100.01');

    expect(app(MoneyCalculator::class)->add($note->subtotal, $note->tax_total))->toBe($note->total)
        ->and($note->total)->toBe('100.0100');
});

it('voids an unpaid invoice with a reason and keeps the number', function () {
    $invoice = $this->invoices->issueForOrder($this->orders->markPaid(placeOrder()));

    $voided = $this->invoices->void($invoice, 'hatalı kesim');

    expect($voided->status)->toBe(InvoiceStatus::Void)
        ->and($voided->number)->toBe($invoice->number)
        ->and(fn () => $this->invoices->void($voided, 'tekrar'))->toThrow(InvoiceException::class);
});

it('links an official legal document', function () {
    $invoice = $this->invoices->issueForOrder($this->orders->markPaid(placeOrder()));

    $linked = $this->invoices->linkLegalDocument($invoice, InvoiceLegalKind::EInvoice, 'GIB2026000001', 'uuid-1');

    expect($linked->legal_kind)->toBe(InvoiceLegalKind::EInvoice)
        ->and($linked->e_document_no)->toBe('GIB2026000001');
});

it('moves the order to refunded states from refund totals', function () {
    $order = $this->orders->markFulfilled($this->orders->markPaid(placeOrder()));
    $payment = Payment::factory()->succeeded()->create([
        'order_id' => $order->id, 'customer_id' => $order->customer_id, 'amount' => '1200.0000', 'gateway' => GatewayKey::Fake, 'kind' => PaymentKind::Checkout,
    ]);
    expect($payment->status)->toBe(PaymentStatus::Succeeded);

    Refund::factory()->succeeded()->create(['payment_id' => $payment->id, 'order_id' => $order->id, 'amount' => '200.0000']);
    expect($this->orders->syncRefundStatus($order)->status)->toBe(OrderStatus::PartiallyRefunded);

    Refund::factory()->succeeded()->create(['payment_id' => $payment->id, 'order_id' => $order->id, 'amount' => '1000.0000']);
    expect($this->orders->syncRefundStatus($order->fresh())->status)->toBe(OrderStatus::Refunded);
});

it('words invoice rule violations in the active interface language', function () {
    app()->setLocale('en');

    $message = InvoiceException::notVoidable('void_has_payment')->getMessage();

    expect($message)->toBe('The invoice cannot be voided: a payment has been received for the invoice; issue a credit note');
});

it('discards the stored PDF when the invoice state changes so it is rendered again with the current state', function () {
    Storage::fake('billing');
    $invoice = $this->invoices->issueForOrder($this->orders->markPaid(placeOrder()));
    Storage::disk('billing')->put('invoices/stale.pdf', 'old');
    $invoice->forceFill(['pdf_path' => 'invoices/stale.pdf', 'pdf_sha256' => hash('sha256', 'old')])->save();

    $voided = $this->invoices->void($invoice, 'hatalı kesim');

    expect($voided->fresh()->pdf_path)->toBeNull()
        ->and($voided->fresh()->pdf_sha256)->toBeNull()
        ->and(Storage::disk('billing')->exists('invoices/stale.pdf'))->toBeFalse();
});
