<?php

namespace App\Livewire\Support\Concerns;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\Support\File;

/** Destek formlarının ek listesi: kaldırma ve `x-ui.attachment` satır verisi. */
trait ManagesAttachments
{
    /** @var list<TemporaryUploadedFile> */
    public array $attachments = [];

    public function removeAttachment(int $index): void
    {
        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);

        // Dizin kaydığı için dosya başı hatalar artık başka dosyayı gösterirdi: ek hataları temizlenir, gönderimde yeniden denetlenir.
        $this->resetErrorBag(array_values(array_filter(
            array_keys($this->getErrorBag()->getMessages()),
            fn (string $key): bool => $key === 'attachments' || str_starts_with($key, 'attachments.'),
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
