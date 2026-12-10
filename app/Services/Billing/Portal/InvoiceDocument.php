<?php

namespace App\Services\Billing\Portal;

use App\Models\Billing\Invoice;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Throwable;

/**
 * Fatura belgesi çıktısı. PDF `spatie/laravel-pdf` ile üretilir ve belge değişmez olduğu için bir kez üretilip
 * `billing` diskinde saklanır (`pdf_path`/`pdf_sha256`). PDF motoru (Browsershot + Chromium) kurulu değilse veya
 * üretim başarısız olursa belge, yazdırma biçimli bağımsız HTML sayfası olarak verilir (tarayıcıdan PDF'e yazdırılır);
 * müşteri hiçbir durumda boş elle dönmez. İstek içinde Chromium başlatılamayan üretim FPM'i için PDF'ler zamanlanmış
 * komutla önceden üretilir (`render`); istek yalnız diskteki dosyayı okur.
 */
final class InvoiceDocument
{
    /** @return Response PDF, yoksa yazdırılabilir HTML */
    public function response(Invoice $invoice): Response
    {
        $pdf = $this->pdf($invoice);
        $filename = $this->filename($invoice);

        if ($pdf !== null) {
            return new Response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
                'Cache-Control' => 'private, no-store',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        return new Response($this->html($invoice), 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * Yazdırma biçimli belge HTML'i (PDF motorunun da kaynağı).
     *
     * @param  bool  $preview  Panel önizlemesi: gömülü çerçevede çalışmayan yazdır düğmesi ve betiği basılmaz
     */
    public function html(Invoice $invoice, bool $preview = false): string
    {
        return view('billing.invoices.document', ['invoice' => $invoice->loadMissing('lines'), 'preview' => $preview])->render();
    }

    /**
     * Faturanın PDF'ini üretip `billing` diskine yazar (zaten varsa dokunmaz). Çalışma sırasında PDF motoru (Chromium) süreç
     * başlatır; üretim FPM'inde süreç işlevleri kapalı olduğundan bu yol zamanlanmış CLI komutundan çağrılır
     * (`billing:render-invoice-pdfs`). Motor yoksa ya da üretim başarısızsa false döner.
     */
    public function render(Invoice $invoice): bool
    {
        return $this->pdf($invoice) !== null;
    }

    /** PDF içeriği; motor yoksa veya üretim başarısızsa null. */
    private function pdf(Invoice $invoice): ?string
    {
        $disk = $this->disk();

        if ($invoice->pdf_path !== null && $disk->exists($invoice->pdf_path)) {
            return (string) $disk->get($invoice->pdf_path);
        }

        // Motor (Browsershot + Chromium) kurulu değilse `Pdf` çağrısı istisna fırlatır ve yazdırılabilir HTML'e düşülür.
        try {
            $content = Pdf::html($this->html($invoice))->format('a4')->generatePdfContent();
        } catch (Throwable $exception) {
            Log::warning('billing.invoice_pdf_failed', ['invoice' => $invoice->public_id, 'error' => $exception::class]);

            return null;
        }

        $path = 'invoices/'.$invoice->public_id.'.pdf';
        $disk->put($path, $content);
        $invoice->forceFill(['pdf_path' => $path, 'pdf_sha256' => hash('sha256', $content)])->save();

        return $content;
    }

    private function disk(): Filesystem
    {
        return Storage::disk((string) config('billing.pdf.disk'));
    }

    /** Dosya adı: belge numarası, dosya sistemi için güvenli karakterlere indirgenir. */
    private function filename(Invoice $invoice): string
    {
        return preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $invoice->number) ?? 'invoice';
    }
}
