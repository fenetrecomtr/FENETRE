<?php

namespace App\Console\Commands\Billing;

use App\Enums\Billing\InvoiceStatus;
use App\Models\Billing\Invoice;
use App\Services\Billing\Portal\InvoiceDocument;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Kesilmiş faturaların PDF'ini CLI'de önceden üretir. Üretim FPM'inde süreç işlevleri kapalı olduğundan (Chromium
 * başlatılamaz) indirme isteği PDF üretemez; bu komut kuyruk/CLI ortamında PDF'i diske yazar, istek yalnız dosyayı okur.
 * Yeni kesilen faturanın satırları tamamlanmış olsun diye yalnız kısa bir bekleme süresini geçmiş faturalar işlenir.
 */
#[Signature('billing:render-invoice-pdfs {--limit=50 : Bir çalıştırmada üretilecek en çok PDF}')]
#[Description('PDF dosyası henüz üretilmemiş kesilmiş faturaların PDF belgesini üretir')]
class RenderInvoicePdfs extends Command
{
    /** Faturanın kesilmesinden sonra PDF üretimine başlamadan önce beklenecek dakika. */
    private const SETTLE_MINUTES = 5;

    public function handle(InvoiceDocument $documents): int
    {
        $generated = 0;
        $failed = 0;

        Invoice::query()
            ->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::Paid->value])
            ->whereNull('pdf_path')
            ->where('issued_at', '<=', now()->subMinutes(self::SETTLE_MINUTES))
            ->orderBy('id')
            ->limit(max(1, (int) $this->option('limit')))
            ->get()
            ->each(function (Invoice $invoice) use ($documents, &$generated, &$failed): void {
                $documents->render($invoice) ? $generated++ : $failed++;
            });

        $this->info(__('billing_gateways.commands.invoice_pdfs', ['generated' => $generated, 'failed' => $failed]));

        // PDF motoru olmayan kurulumda başarısızlık komut hatası sayılmaz: fatura yazdırılabilir HTML olarak verilmeye devam eder.
        return self::SUCCESS;
    }
}
