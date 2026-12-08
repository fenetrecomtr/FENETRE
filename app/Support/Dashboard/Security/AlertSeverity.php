<?php

namespace App\Support\Dashboard\Security;

/** Güvenlik uyarısı önem düzeyi; `rank()` büyük olan daha ciddidir. */
enum AlertSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    public function rank(): int
    {
        return match ($this) {
            self::Info => 1,
            self::Warning => 2,
            self::Critical => 3,
        };
    }

    /** Bu düzeydeki bir uyarının bir kullanıcı için en çok kaç saat ertelenebileceği (kritik uyarı en çok 24 saat). */
    public function maxSnoozeHours(): int
    {
        return $this === self::Critical ? 24 : 24 * 30;
    }
}
