{{--
    Fatura / kredi notu belge önizlemesi. Belge dili faturanın kendi dilidir (panel diline bağlı değil); tutarlar
    yalnızca biçimlenir, hesap yapılmaz. Yazdırma çıktısında yalnız `.invoice-document` basılır.
--}}
@php
    /** @var \App\Models\Billing\Invoice $invoice */
    $invoice = $getRecord();
    $locale = $invoice->locale;
    $currency = $invoice->currency->value;
    $money = fn (string $amount): string => (new \App\Support\Money($amount, $currency))->format($locale);
    $t = fn (string $key): string => __('billing_panel.invoice_doc.'.$key, [], $locale);
    $isCreditNote = $invoice->series === \App\Enums\Billing\InvoiceSeries::CreditNote;
    $taxNote = $invoice->tax_note_key !== null ? __('billing.tax_notes.'.$invoice->tax_note_key, [], $locale) : null;
@endphp

<style>
    .invoice-document { background: #fff; color: #111827; border: 1px solid #e5e7eb; border-radius: .5rem; padding: 2rem; font-size: .875rem; line-height: 1.5; }
    .invoice-document h3 { font-size: 1.25rem; font-weight: 700; margin: 0 0 .25rem; }
    .invoice-document table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
    .invoice-document th { text-align: left; font-weight: 600; border-bottom: 2px solid #111827; padding: .5rem .25rem; }
    .invoice-document td { border-bottom: 1px solid #e5e7eb; padding: .5rem .25rem; vertical-align: top; }
    .invoice-document .num { text-align: right; white-space: nowrap; }
    .invoice-document .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 1.5rem; }
    .invoice-document .muted { color: #6b7280; }
    .invoice-document .totals { margin: 1rem 0 0 auto; width: 18rem; }
    .invoice-document .totals div { display: flex; justify-content: space-between; padding: .125rem 0; }
    .invoice-document .totals .grand { border-top: 2px solid #111827; margin-top: .25rem; padding-top: .5rem; font-weight: 700; font-size: 1rem; }
    .invoice-document .notice { margin-top: 1.5rem; padding-top: .75rem; border-top: 1px solid #e5e7eb; font-size: .75rem; color: #6b7280; }
    @media print {
        body * { visibility: hidden; }
        .invoice-document, .invoice-document * { visibility: visible; }
        .invoice-document { position: absolute; inset: 0 auto auto 0; width: 100%; border: 0; border-radius: 0; padding: 0; }
    }
</style>

<article class="invoice-document" lang="{{ $locale }}">
    <header>
        <h3>{{ $isCreditNote ? $t('credit_note') : $t('invoice') }}</h3>
        <div class="muted">
            {{ $invoice->number ?? $t('draft') }}
            @if ($invoice->issued_at) &middot; {{ $invoice->issued_at->locale($locale)->isoFormat('LL') }} @endif
            @if ($invoice->originalInvoice) &middot; {{ $t('original') }}: {{ $invoice->originalInvoice->number }} @endif
        </div>
    </header>

    <div class="parties">
        <section>
            <strong>{{ $t('seller') }}</strong>
            <div>{{ $invoice->seller_name }}</div>
            @if ($invoice->seller_address) <div>{!! nl2br(e($invoice->seller_address)) !!}</div> @endif
            @if ($invoice->seller_tax_office) <div class="muted">{{ $t('tax_office') }}: {{ $invoice->seller_tax_office }}</div> @endif
            @if ($invoice->seller_tax_id) <div class="muted">{{ $t('tax_id') }}: {{ $invoice->seller_tax_id }}</div> @endif
            @if ($invoice->seller_email) <div class="muted">{{ $invoice->seller_email }}</div> @endif
        </section>
        <section>
            <strong>{{ $t('buyer') }}</strong>
            <div>{{ $invoice->bill_name }}</div>
            @if ($invoice->bill_address) <div>{!! nl2br(e($invoice->bill_address)) !!}</div> @endif
            <div>{{ trim(($invoice->bill_postal_code ?? '').' '.($invoice->bill_city ?? '').' '.($invoice->bill_country ?? '')) }}</div>
            @if ($invoice->bill_tax_office) <div class="muted">{{ $t('tax_office') }}: {{ $invoice->bill_tax_office }}</div> @endif
            @if ($invoice->bill_tax_id) <div class="muted">{{ $t('tax_id') }}: {{ $invoice->bill_tax_id }}</div> @endif
        </section>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ $t('description') }}</th>
                <th class="num">{{ $t('net') }}</th>
                <th class="num">{{ $t('tax_rate') }}</th>
                <th class="num">{{ $t('tax') }}</th>
                <th class="num">{{ $t('total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td>
                        {{ $line->description }}
                        @if ($line->period_start && $line->period_end)
                            <div class="muted">{{ $line->period_start->locale($locale)->isoFormat('L') }} &ndash; {{ $line->period_end->locale($locale)->isoFormat('L') }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $money($line->net_amount) }}</td>
                    <td class="num">{{ rtrim(rtrim($line->tax_rate, '0'), '.') }} %</td>
                    <td class="num">{{ $money($line->tax_amount) }}</td>
                    <td class="num">{{ $money($line->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>{{ $t('subtotal') }}</span><span>{{ $money($invoice->subtotal) }}</span></div>
        @if (\Brick\Math\BigDecimal::of($invoice->discount_total)->isPositive())
            <div><span>{{ $t('discount') }}</span><span>-{{ $money($invoice->discount_total) }}</span></div>
        @endif
        <div><span>{{ $t('tax') }}</span><span>{{ $money($invoice->tax_total) }}</span></div>
        <div class="grand"><span>{{ $t('total') }}</span><span>{{ $money($invoice->total) }}</span></div>
    </div>

    @if ($taxNote)
        <p class="notice">{{ $taxNote }}</p>
    @endif
    @if ($invoice->legal_kind === \App\Enums\Billing\InvoiceLegalKind::InformationalReceipt)
        <p class="notice">{{ $t('informational') }}</p>
    @endif
    @if ($invoice->e_document_no)
        <p class="notice">{{ $t('legal_document') }}: {{ $invoice->e_document_no }}</p>
    @endif
</article>
