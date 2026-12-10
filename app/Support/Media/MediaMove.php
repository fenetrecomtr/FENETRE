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
    ) {}

    /** Hedef yol: `klasör/ad`. */
    public function toPath(): string
    {
        return $this->toFolder.'/'.$this->toFileName;
    }
}
