<?php

namespace App\Livewire\Support\Concerns;

use App\Services\Support\Portal\PortalConfig;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\Support\File;

/** Destek formlarının ek listesi: kaldırma ve `x-ui.attachment` satır verisi. */
trait ManagesAttachments
{
    /** @var list<TemporaryUploadedFile> */
    public array $attachments = [];

    /**
     * Yeni seçilen ekleri hemen denetler: kabul edilmeyen türdeki ya da adet sınırını aşan geçici dosya diskten silinir.
     * Form herkese açık olduğundan, denetim yalnız gönderimde yapılsaydı kabul edilmeyen dosyalar geçici dizinde kalırdı.
     * Boyut sınırını aşan dosya listede kalır ve dosya başı hatayla gösterilir (Livewire yükleme sınırı zaten üst sınırdır).
     */
    public function updatedAttachments(): void
    {
        $limit = app(PortalConfig::class)->maxAttachments();
        $allowed = array_map('strtolower', (array) config('support.inbound.attachments.allowed_extensions'));
        $blocked = array_map('strtolower', (array) config('support.inbound.attachments.blocked_extensions'));
        $kept = [];

        foreach ($this->attachments as $file) {
            $parts = explode('.', strtolower($file->getClientOriginalName()));
            $acceptable = count($kept) < $limit
                && in_array(end($parts), $allowed, true)
                && array_intersect(array_slice($parts, 1), $blocked) === [];

            if ($acceptable) {
                $kept[] = $file;

                continue;
            }

            $file->delete();
        }

        if (count($kept) !== count($this->attachments)) {
            $this->addError('attachments', __('support_portal.form.errors.attachment_rejected'));
        }

        $this->attachments = $kept;
    }

    public function removeAttachment(int $index): void
    {
        // Dizin kaydığı için `array_splice` ile çıkarılır; böylece liste sıralı kalır.
        if (isset($this->attachments[$index])) {
            array_splice($this->attachments, $index, 1);
        }

        // Dizin kaydığı için dosya başı hatalar artık başka dosyayı gösterirdi: ek hataları temizlenir, gönderimde yeniden denetlenir.
        $this->resetErrorBag(array_values(array_filter(
            array_keys($this->getErrorBag()->getMessages()),
            fn (int|string $key): bool => (string) $key === 'attachments' || str_starts_with((string) $key, 'attachments.'),
        )) ?: ['attachments']);
    }

    /**
     * Ek satırları: ad, okunur boyut, dosya başı hata ve benzersiz kaldırma adı (aynı adlı dosyalar sıra numarasıyla ayrılır).
     *
     * @return list<array{index: int, name: string, size: string, error: string|null, removeLabel: string}>
     */
    protected function attachmentRows(): array
    {
        $names = array_map(fn (TemporaryUploadedFile $file): string => $file->getClientOriginalName(), $this->attachments);
        $totals = array_count_values($names);
        $seen = [];
        $rows = [];

        foreach ($names as $index => $name) {
            $seen[$name] = ($seen[$name] ?? 0) + 1;
            $unique = $totals[$name] > 1 ? __('ds_primitives.attachment_nth', ['name' => $name, 'position' => $seen[$name]]) : $name;

            $rows[] = [
                'index' => $index,
                'name' => $name,
                'size' => File::getHumanReadableSize((int) $this->attachments[$index]->getSize()),
                'error' => $this->getErrorBag()->first('attachments.'.$index) ?: null,
                'removeLabel' => __('ds_primitives.attachment_remove', ['name' => $unique]),
            ];
        }

        return $rows;
    }
}
