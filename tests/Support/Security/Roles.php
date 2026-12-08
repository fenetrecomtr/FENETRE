<?php

namespace Tests\Support\Security;

use App\Enums\UserRole;
use App\Models\User;

/** Beş panel rolünü fabrika ile üretir; matris testleri rol listesini buradan alır. */
final class Roles
{
    /** @return list<UserRole> */
    public static function all(): array
    {
        return UserRole::cases();
    }

    /** Verilen rolde etkin bir kullanıcı üretir. */
    public static function user(UserRole $role): User
    {
        return User::factory()->state(['role' => $role])->create();
    }

    /** @return array<string, UserRole> Pest veri kümesi: rol adı => rol. */
    public static function dataset(): array
    {
        return array_combine(array_map(fn (UserRole $role): string => $role->value, self::all()), self::all());
    }
}
