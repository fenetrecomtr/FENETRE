<?php

namespace App\Services\Support\Inbound;

/** Varsayılan tarayıcı: EICAR test imzası ile yürütülebilir dosya başlıkları (PE, ELF, Mach-O, kabuk betiği). */
class SignatureAttachmentScanner implements AttachmentScanner
{
    private const EICAR = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';

    /** Başlık baytı => neden. */
    private const EXECUTABLE_MAGIC = [
        'MZ' => 'executable_pe',
        "\x7FELF" => 'executable_elf',
        "\xCF\xFA\xED\xFE" => 'executable_macho',
        "\xCE\xFA\xED\xFE" => 'executable_macho',
        "\xFE\xED\xFA\xCF" => 'executable_macho',
        '#!' => 'script_shebang',
    ];

    public function inspect(string $content): ?string
    {
        if (str_contains($content, self::EICAR)) {
            return 'eicar';
        }

        foreach (self::EXECUTABLE_MAGIC as $magic => $reason) {
            if (str_starts_with($content, $magic)) {
                return $reason;
            }
        }

        return null;
    }
}
