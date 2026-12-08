<?php

namespace App\Filament\Actions\Licensing;

use App\Services\Licensing\Release\ReleaseChannel;

/** Kanal alanının form durumunu (enum ya da metin) tek tipe çevirir; geçersiz/boş değer `null` olur. */
final class ChannelInput
{
    public static function from(mixed $value): ?ReleaseChannel
    {
        return $value instanceof ReleaseChannel ? $value : ReleaseChannel::tryFrom((string) $value);
    }
}
