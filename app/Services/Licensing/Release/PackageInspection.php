<?php

namespace App\Services\Licensing\Release;

/** Paket incelemesinin sonucu. `errors` boşsa paket güvenlidir; ayrıntı `license_releases.inspection` sütununa yazılır. */
final readonly class PackageInspection
{
    /**
     * @param  list<array{code: string, entry?: string}>  $errors
     * @param  list<string>  $deletePaths  Güncelleme bildirimindeki silinecek yollar.
     */
    public function __construct(
        public string $sha256,
        public int $size,
        public int $entryCount,
        public int $unpackedBytes,
        public ?string $versionMarker,
        public array $deletePaths,
        public array $errors,
    ) {}

    public function passed(): bool
    {
        return $this->errors === [];
    }

    /** İlk hatanın kodu (kayıtta `failure_reason`); hata yoksa null. */
    public function failureCode(): ?string
    {
        return $this->errors[0]['code'] ?? null;
    }

    /** @return array<string, mixed> JSON olarak saklanan tanı çıktısı. */
    public function toArray(): array
    {
        return [
            'entry_count' => $this->entryCount,
            'unpacked_bytes' => $this->unpackedBytes,
            'version_marker' => $this->versionMarker,
            'delete_paths' => $this->deletePaths,
            'errors' => $this->errors,
        ];
    }
}
