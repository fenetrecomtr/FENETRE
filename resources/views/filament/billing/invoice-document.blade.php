{{--
    Fatura / kredi notu belge önizlemesi: PDF ve yazdırma çıktısıyla aynı şablon (`billing/invoices/document`) gömülü çerçevede
    gösterilir; ikinci bir şablon kopyası yoktur. Belge dili faturanın kendi dilidir (panel diline bağlı değil).
    Çerçeve korumalıdır (`sandbox`): belge betik çalıştırmaz, panel oturumuna ve stiline erişemez.
--}}
@php
    /** @var \App\Models\Billing\Invoice $invoice */
    $invoice = $getRecord();
@endphp

<iframe
    class="w-full h-[48rem] rounded-lg bg-white ring-1 ring-gray-950/10"
    sandbox
    referrerpolicy="no-referrer"
    title="{{ __('billing_panel.invoices.sections.document') }}"
    srcdoc="{{ app(\App\Services\Billing\Portal\InvoiceDocument::class)->html($invoice, preview: true) }}"
></iframe>
