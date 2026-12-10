<?php

use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Filament\Resources\Billing\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Billing\Payments\Pages\ViewPayment;
use App\Models\Billing\Invoice;
use App\Models\Billing\Refund;
use App\Models\User;
use App\Services\Billing\Fulfillment\ManualPaymentService;
use App\Services\Billing\Ledger\LedgerService;
use Livewire\Livewire;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;

beforeEach(function () {
    $this->scenario = new PurchaseScenario;
    PurchaseScenario::captureNotifications();
    $this->actingAs(User::factory()->owner()->create());
    session(['sudo_confirmed_at' => now()->timestamp]);

    // Havale ile ödenmiş sipariş: ödeme + paid fatura.
    $order = $this->scenario->placeOrder();
    ['payment' => $this->payment] = app(ManualPaymentService::class)->approve($order, 'DEKONT-1');
    $this->invoice = Invoice::query()->where('order_id', $order->id)->sole();
});

it('renders the invoice document preview in the invoice language with formatted amounts', function () {
    Livewire::test(ViewInvoice::class, ['record' => $this->invoice->public_id])
        ->assertSee($this->invoice->number)
        ->assertSee(__('billing_panel.invoice_doc.invoice', [], $this->invoice->locale))
        ->assertSee(__('billing_panel.invoices.actions.print'));
});

it('issues a partial credit note and keeps the invoice number', function () {
    Livewire::test(ViewInvoice::class, ['record' => $this->invoice->public_id])
        ->callAction('issueCreditNote', data: ['amount' => '240.00', 'reason' => 'Hizmet kesintisi'])
        ->assertHasNoActionErrors();

    $note = Invoice::query()->where('series', InvoiceSeries::CreditNote->value)->sole();

    expect($note->number)->not->toBeNull()
        ->and($note->total)->toBe('240.0000')
        ->and($note->original_invoice_id)->toBe($this->invoice->id)
        ->and($this->invoice->refresh()->number)->not->toBeNull();
});

it('rejects a credit note above the remaining creditable amount', function () {
    Livewire::test(ViewInvoice::class, ['record' => $this->invoice->public_id])
        ->callAction('issueCreditNote', data: ['amount' => '99999.00', 'reason' => 'Fazla'])
        ->assertNotified();

    expect(Invoice::query()->where('series', InvoiceSeries::CreditNote->value)->count())->toBe(0);
});

it('does not offer void on a paid invoice but voids an unpaid issued invoice with a reason', function () {
    Livewire::test(ViewInvoice::class, ['record' => $this->invoice->public_id])->assertActionHidden('voidInvoice');

    $open = Invoice::factory()->issuedWithLine('INV-2026-009999')->create(['customer_id' => $this->scenario->customer->id]);

    Livewire::test(ViewInvoice::class, ['record' => $open->public_id])
        ->callAction('voidInvoice', data: ['reason' => 'Hatalı kesim']);

    expect($open->refresh()->status)->toBe(InvoiceStatus::Void)
        ->and($open->number)->toBe('INV-2026-009999');
});

it('links an official e-archive document to a legal invoice', function () {
    Livewire::test(ViewInvoice::class, ['record' => $this->invoice->public_id])
        ->callAction('linkLegalDocument', data: ['kind' => 'e_archive', 'document_no' => 'GIB2026000000001']);

    expect($this->invoice->refresh()->e_document_no)->toBe('GIB2026000000001');
});

it('refunds a payment partially, creates the credit note and updates the ledger', function () {
    Livewire::test(ViewPayment::class, ['record' => $this->payment->public_id])
        ->callAction('refundPayment', data: ['amount' => '300.00', 'reason' => 'customer_request', 'revoke_entitlements' => false])
        ->assertHasNoActionErrors();

    $refund = Refund::query()->sole();

    expect($refund->status)->toBe(RefundStatus::Succeeded)
        ->and($refund->amount)->toBe('300.0000')
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and(Invoice::query()->where('series', InvoiceSeries::CreditNote->value)->count())->toBe(1)
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000');
});

it('does not refund more than the remaining amount', function () {
    Livewire::test(ViewPayment::class, ['record' => $this->payment->public_id])
        ->callAction('refundPayment', data: ['amount' => '5000.00', 'reason' => 'customer_request'])
        ->assertNotified();

    expect(Refund::query()->count())->toBe(0)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Succeeded);
});

it('requires a correct password for a refund and leaves the payment untouched on failure', function () {
    session()->forget('sudo_confirmed_at');

    Livewire::test(ViewPayment::class, ['record' => $this->payment->public_id])
        ->callAction('refundPayment', data: ['amount' => '100.00', 'reason' => 'customer_request', 'sudo_password' => 'wrong-password'])
        ->assertNotified(__('security.sudo.failed'));

    expect(Refund::query()->count())->toBe(0);
});

it('hides the refund action from viewers', function () {
    $this->actingAs(User::factory()->viewer()->create());
    Livewire::test(ViewPayment::class, ['record' => $this->payment->public_id])->assertActionHidden('refundPayment');
});

it('hides the refund action once a payment is fully refunded', function () {
    Livewire::test(ViewPayment::class, ['record' => $this->payment->public_id])
        ->callAction('refundPayment', data: ['amount' => $this->payment->amount, 'reason' => 'customer_request', 'revoke_entitlements' => false])
        ->assertHasNoActionErrors();

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Refunded);

    Livewire::test(ViewPayment::class, ['record' => $this->payment->public_id])->assertActionHidden('refundPayment');
});

it('shows only the card brand and last four digits of the card on a payment', function () {
    $this->payment->forceFill(['card_brand' => 'visa', 'card_last4' => '4242'])->save();

    // Kart verisinden yalnız marka ve son dört hane tutulur; sağlayıcı referansları yönetici ekranında bilerek görünür.
    Livewire::test(ViewPayment::class, ['record' => $this->payment->public_id])
        ->assertSee('4242')
        ->assertSee('visa', false);
});
