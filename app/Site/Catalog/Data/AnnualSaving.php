<?php

namespace App\Site\Catalog\Data;

/**
 * Yıllık ödemenin saklı fiyatlardan türetilen değeri. Tutarlar dilin para biçimindedir; tasarruf ve yüzde AŞAĞI,
 * aylık karşılık YUKARI yuvarlanır (kazanç hiçbir yönde abartılmaz).
 */
final readonly class AnnualSaving
{
    public function __construct(
        public string $saving,
        public string $monthlyEquivalent,
        public int $percent,
        public string $note,
    ) {}
}
