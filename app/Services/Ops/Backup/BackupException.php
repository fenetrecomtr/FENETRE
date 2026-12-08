<?php

namespace App\Services\Ops\Backup;

use RuntimeException;

/**
 * Yedekleme, doğrulama veya geri yükleme hatası. `reason` kısa bir kod'dur (`ops_panel.backups.errors.<kod>`);
 * kayda ve kullanıcıya yalnız bu kod gider. Ham araç çıktısı (yol, ana makine adı) günlüğe yazılır, kayda yazılmaz.
 */
final class BackupException extends RuntimeException
{
    private function __construct(public readonly string $reason, string $detail = '')
    {
        parent::__construct($detail === '' ? $reason : "{$reason}: {$detail}");
    }

    public static function because(string $reason, string $detail = ''): self
    {
        return new self($reason, $detail);
    }
}
