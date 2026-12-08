<?php

namespace App\Support\Dashboard\Security;

use App\Filament\Resources\Users\UserResource;

/** Uyarılardan ilgili liste sayfasına bağlantılar; panel bağlamı yoksa (konsol) bağlantı üretilmez. */
final class SecurityLinks
{
    public static function users(): ?string
    {
        return rescue(fn (): string => UserResource::getUrl('index'), null, false);
    }
}
