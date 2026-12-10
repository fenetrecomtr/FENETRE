<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\EDocumentStatus;
use App\Enums\Billing\InvoiceLegalKind;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Currency;
use App\Models\Billing\Invoice;
use App\Models\Billing\InvoiceLine;
use Database\Factories\Billing\Concerns\CreatesCustomers;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Varsayılan olarak TASLAK fatura üretir (satırlar yalnız taslakta eklenebilir). Kesilmiş belge için
 * `issuedWithLine()` kullanılır: satırı taslakken yazar, sonra kesim durumuna geçirir.
 *
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    use CreatesCustomers;

    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'series' => InvoiceSeries::Invoice,
            'status' => InvoiceStatus::Draft,
            'customer_id' => fn (): int => self::newCustomerId(),
            'currency' => Currency::TRY,
            'subtotal' => '100.0000',
            'discount_total' => '0.0000',
            'tax_total' => '20.0000',
            'total' => '120.0000',
            'tax_rate' => '20.0000',
            'locale' => config('locales.default'),
            'legal_kind' => InvoiceLegalKind::InformationalReceipt,
            'e_document_status' => EDocumentStatus::Pending,
        ];
    }

    /** Tek satırlı, kesilmiş (numaralı) fatura. */
    public function issuedWithLine(?string $number = null): static
    {
        return $this->afterCreating(function (Invoice $invoice) use ($number): void {
            $number ??= 'INV-'.now()->year.'-'.fake()->unique()->numerify('######');

            (new InvoiceLine)->forceFill([
                'invoice_id' => $invoice->id,
                'description' => 'Hizmet',
                'quantity' => 1,
                'unit_amount' => $invoice->subtotal,
                'discount_amount' => $invoice->discount_total,
                'net_amount' => $invoice->subtotal,
                'tax_rate' => $invoice->tax_rate,
                'tax_amount' => $invoice->tax_total,
                'total' => $invoice->total,
                'sort_order' => 0,
            ])->save();

            $invoice->forceFill(['number' => $number, 'status' => InvoiceStatus::Issued, 'issued_at' => now(), 'due_at' => now()])->save();
        });
    }
}
