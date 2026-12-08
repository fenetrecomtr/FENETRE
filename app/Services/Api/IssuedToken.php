<?php

namespace App\Services\Api;

use App\Models\Api\PersonalAccessToken;

/** Yeni oluşturulan jeton ve ham değeri. Ham değer yalnız bu nesnede bulunur; saklanmaz ve tekrar okunamaz. */
final readonly class IssuedToken
{
    public function __construct(
        public PersonalAccessToken $token,
        public string $plainText,
    ) {}
}
