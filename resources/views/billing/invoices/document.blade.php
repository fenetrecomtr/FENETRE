{{--
    Fatura / kredi notu belgesi: PDF motorunun (Browsershot) kaynağı ve PDF üretilemezse yazdırılabilir yedek sayfa.
    Tek başına çalışır (tasarım sistemi CSS'i yüklenmez; PDF motoru uygulama kökenine erişemeyebilir): renkler ve ölçüler
    tasarım sistemiyle aynı değerlerdir, yazı tipi Geist'tir ve yüklenemezse sistem yazı tipine düşer.
    Belge dili faturanın kendi dilidir; tutarlar yalnızca biçimlenir (`Money`), hesap yapılmaz.

    Veri: $invoice (`Invoice`, satırları yüklü), $preview (isteğe bağlı: panel önizlemesinde yazdır düğmesi basılmaz). Tarayıcıda gösterildiğinde site İçerik Güvenliği Politikası nonce'unu kullanır.
--}}
@php
    /** @var \App\Models\Billing\Invoice $invoice */
    $locale = $invoice->locale;
    $currency = $invoice->currency->value;
    $money = fn (string $amount): string => (new \App\Support\Money($amount, $currency))->format($locale);
    $date = fn (?\Carbon\CarbonInterface $at): ?string => $at?->copy()->locale($locale)->isoFormat('LL');
    $t = fn (string $key): string => __('billing_panel.invoice_doc.'.$key, [], $locale);
    // "Etiket: değer" çifti belge dilinin tipografisiyle birleştirilir (örn. Fransızcada iki nokta öncesi boşluk).
    $billCountry = filled($invoice->bill_country) ? \App\Support\Countries::name($invoice->bill_country, $locale) : '';
    $pair = fn (string $labelKey, ?string $value): string => __('billing_panel.invoice_doc.field', ['label' => $t($labelKey), 'value' => $value], $locale);
    $isCreditNote = $invoice->series === \App\Enums\Billing\InvoiceSeries::CreditNote;
    $title = $isCreditNote ? $t('credit_note') : $t('invoice');
    $taxNote = $invoice->tax_note_key !== null ? __($invoice->tax_note_key, [], $locale) : null;
    $nonce = \App\Support\Ops\CspNonce::for(request());
    $discount = \Brick\Math\BigDecimal::of($invoice->discount_total)->isPositive();
    $preview ??= false;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} {{ $invoice->number }}</title>
    <style @if ($nonce) nonce="{{ $nonce }}" @endif>
        @font-face { font-family: "Geist"; font-weight: 400; font-display: swap; src: url("{{ asset(\App\Support\DesignSystem\FontFiles::REGULAR) }}") format("woff2"); }
        @font-face { font-family: "Geist"; font-weight: 600; font-display: swap; src: url("{{ asset(\App\Support\DesignSystem\FontFiles::SEMIBOLD) }}") format("woff2"); }

        @page { size: A4; margin: 16mm 14mm; }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            color: #0f1115;
            font: 400 9.5pt/1.45 "Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        main { max-width: 182mm; margin: 0 auto; padding: 16px; }

        .muted { color: #565c69; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }

        .bar { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; padding-bottom: 12px; border-bottom: 1px solid #e3e5ea; }
        .seller-name { margin: 0; font-size: 11pt; font-weight: 600; }
        .doc-title { margin: 0; font-size: 13pt; font-weight: 600; text-align: right; }
        .doc-meta { margin: 2px 0 0; text-align: right; }

        .badge { display: inline-block; margin-top: 6px; padding: 1px 8px; border: 1px solid #cfd3da; border-radius: 9999px; font-size: 8pt; font-weight: 600; }
        .badge[data-status="paid"] { border-color: #116a34; color: #116a34; background: #e8f6ee; }
        .badge[data-status="void"] { border-color: #565c69; color: #565c69; background: #f5f6f8; }
        .badge[data-status="issued"] { border-color: #8a5100; color: #8a5100; background: #fdf3e1; }

        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 14px; }
        .party-label { margin: 0 0 3px; color: #565c69; font-size: 8pt; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; }
        .party p { margin: 0; }
        .party .name { font-weight: 600; }

        table { width: 100%; margin-top: 16px; border-collapse: collapse; }
        th { padding: 6px 4px; border-bottom: 1px solid #0f1115; color: #565c69; font-size: 8pt; font-weight: 600; text-align: left; }
        th.num { text-align: right; }
        td { padding: 6px 4px; border-bottom: 1px solid #e3e5ea; vertical-align: top; }
        tr { break-inside: avoid; }

        .totals { width: 70mm; margin: 12px 0 0 auto; }
        .totals div { display: flex; justify-content: space-between; gap: 12px; padding: 2px 0; }
        .totals .grand { margin-top: 4px; padding-top: 6px; border-top: 1px solid #0f1115; font-size: 11pt; font-weight: 600; }

        .notice { margin: 14px 0 0; padding-top: 8px; border-top: 1px solid #e3e5ea; color: #565c69; font-size: 8pt; }

        .print { margin: 0 0 12px; }
        .print button { padding: 4px 12px; border: 1px solid #cfd3da; border-radius: 6px; background: #fff; color: #0f1115; font: inherit; cursor: pointer; }

        @media print { .print { display: none; } main { padding: 0; } }
    </style>
</head>
<body>
<main>
    @unless ($preview)
        <p class="print"><button type="button" id="print-document">{{ __('site_customer_area.invoice.print', [], $locale) }}</button></p>
    @endunless

    <header class="bar">
        <p class="seller-name">{{ $invoice->seller_name }}</p>
        <div>
            <h1 class="doc-title">{{ $title }}</h1>
            <p class="doc-meta muted">
                {{ $invoice->number }}
                @if ($invoice->issued_at) &middot; {{ $date($invoice->issued_at) }} @endif
            </p>
            @if ($invoice->originalInvoice)
                <p class="doc-meta muted">{{ $pair('original', $invoice->originalInvoice->number) }}</p>
            @endif
            <p class="doc-meta"><span class="badge" data-status="{{ $invoice->status->value }}">{{ $invoice->status->getLabel($locale) }}</span></p>
        </div>
    </header>

    <div class="parties">
        <section class="party">
            <p class="party-label">{{ $t('seller') }}</p>
            <p class="name">{{ $invoice->seller_name }}</p>
            @if ($invoice->seller_address) <p>{!! nl2br(e($invoice->seller_address)) !!}</p> @endif
            @if ($invoice->seller_tax_office) <p class="muted">{{ $pair('tax_office', $invoice->seller_tax_office) }}</p> @endif
            @if ($invoice->seller_tax_id) <p class="muted">{{ $pair('tax_id', $invoice->seller_tax_id) }}</p> @endif
            @if ($invoice->seller_email) <p class="muted">{{ $invoice->seller_email }}</p> @endif
        </section>
        <section class="party">
            <p class="party-label">{{ $t('buyer') }}</p>
            <p class="name">{{ $invoice->bill_name }}</p>
            @if ($invoice->bill_address) <p>{!! nl2br(e($invoice->bill_address)) !!}</p> @endif
            <p>{{ trim(($invoice->bill_postal_code ?? '').' '.($invoice->bill_city ?? '').' '.$billCountry) }}</p>
            @if ($invoice->bill_tax_office) <p class="muted">{{ $pair('tax_office', $invoice->bill_tax_office) }}</p> @endif
            @if ($invoice->bill_tax_id) <p class="muted">{{ $pair('tax_id', $invoice->bill_tax_id) }}</p> @endif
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
                            <div class="muted">{{ $date($line->period_start) }} &ndash; {{ $date($line->period_end) }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $money($line->net_amount) }}</td>
                    <td class="num">{{ \App\Support\Money::percent($line->tax_rate, $locale) }}</td>
                    <td class="num">{{ $money($line->tax_amount) }}</td>
                    <td class="num">{{ $money($line->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span class="muted">{{ $t('subtotal') }}</span><span class="num">{{ $money($invoice->subtotal) }}</span></div>
        @if ($discount)
            <div><span class="muted">{{ $t('discount') }}</span><span class="num">-{{ $money($invoice->discount_total) }}</span></div>
        @endif
        <div><span class="muted">{{ $t('tax') }}</span><span class="num">{{ $money($invoice->tax_total) }}</span></div>
        <div class="grand"><span>{{ $t('total') }}</span><span class="num">{{ $money($invoice->total) }}</span></div>
    </div>

    @if ($taxNote)
        <p class="notice">{{ $taxNote }}</p>
    @endif
    @if ($invoice->legal_kind === \App\Enums\Billing\InvoiceLegalKind::InformationalReceipt)
        <p class="notice">{{ $t('informational') }}</p>
    @endif
    @if ($invoice->e_document_no)
        <p class="notice">{{ $pair('legal_document', $invoice->e_document_no) }}</p>
    @endif
</main>

@unless ($preview)
    <script @if ($nonce) nonce="{{ $nonce }}" @endif>
        document.getElementById('print-document').addEventListener('click', function () { window.print(); });
    </script>
@endunless
</body>
</html>
