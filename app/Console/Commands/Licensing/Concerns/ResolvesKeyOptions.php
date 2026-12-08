<?php

namespace App\Console\Commands\Licensing\Concerns;

use Illuminate\Support\Str;

/** İmza anahtarı komutlarının ortak seçenek çözümlemesi (anahtar kimliği ve bit uzunluğu). */
trait ResolvesKeyOptions
{
    /** Verilen kimlik; yoksa `YYYY-MM-xxxx` biçiminde otomatik kimlik. */
    private function keyId(): string
    {
        return (string) ($this->option('kid') ?: now()->format('Y-m').'-'.Str::lower(Str::random(4)));
    }

    /** Verilen bit uzunluğu; yoksa yapılandırmadaki değer. */
    private function keyBits(): int
    {
        return (int) ($this->option('bits') ?: config('licensing.signing.bits'));
    }
}
