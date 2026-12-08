<?php

namespace App\Support\Media;

/**
 * Bir medya kaydının yeni düzene taşınma adımı (`MediaRelocator` planının satırı).
 */
final readonly class MediaMove
{
    public function __construct(
        public int $mediaId,
        public string $collection,
        public string $fromPath,
        public string $toFolder,
        public string $toFileName,
        public string $fromFileName,
    ) {}

    /** Hedef yol: `klasör/ad`. */
    public function toPath(): string
    {
        return $this->toFolder.'/'.$this->toFileName;
    }

    /** Ad da değişiyor mu (temizleme ya da çakışma eki)? */
    public function renames(): bool
    {
        return $this->fromFileName !== $this->toFileName;
    }
}
