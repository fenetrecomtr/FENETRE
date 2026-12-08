<?php

namespace App\Services\Accounts;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Var olmayan hesapta da parola denetimi yapılabilmesi için geçerli ayarlarla üretilmiş, kimseye ait olmayan özet. */
final class DummyHash
{
    public static function value(): string
    {
        return (string) Cache::rememberForever(
            'accounts:dummy-hash:'.config('hashing.driver').':'.config('hashing.bcrypt.rounds'),
            fn (): string => Hash::make(Str::random(40)),
        );
    }
}
