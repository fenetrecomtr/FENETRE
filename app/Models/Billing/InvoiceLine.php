<?php

namespace App\Models\Billing;

use App\Enums\Billing\InvoiceStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\Exceptions\ImmutableRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fatura satırı. Satırlar yalnız fatura taslakken eklenir/değişir/silinir; belge kesildikten sonra değişmezdir.
 *
 * @property BillingPeriod|null $billing_period
 * @property string $unit_amount
 * @property string $discount_amount
 * @property string $net_amount
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $total
 * @property CarbonImmutable|null $period_start
 * @property CarbonImmutable|null $period_end
 */
class InvoiceLine extends Model
{
    protected static function booted(): void
    {
        static::creating(fn (self $line) => self::assertDraft($line));
        static::updating(function (self $line): void {
            self::assertDraft($line);

            // Satır başka faturaya taşınıyorsa kaynak fatura da taslak olmalı: kesilmiş faturadan satır çıkarılamaz.
            if ($line->isDirty('invoice_id')) {
                self::assertDraft($line, (int) $line->getOriginal('invoice_id'));
            }
        });
        static::deleting(fn (self $line) => self::assertDraft($line));
    }

    /** Satırın (ya da verilen) faturası taslak değilse değişikliği reddeder. */
    private static function assertDraft(self $line, ?int $invoiceId = null): void
    {
        $status = Invoice::query()->whereKey($invoiceId ?? $line->invoice_id)->value('status');

        // Eloquent `value()` model cast'ini uygular: durum enum olarak döner.
        if ($status !== InvoiceStatus::Draft) {
            throw ImmutableRecord::columns($line, ['invoice_id']);
        }
    }

    protected function casts(): array
    {
        return [
            'billing_period' => BillingPeriod::class,
            'unit_amount' => 'decimal:4',
            'discount_amount' => 'decimal:4',
            'net_amount' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'total' => 'decimal:4',
            'period_start' => 'immutable_date',
            'period_end' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
