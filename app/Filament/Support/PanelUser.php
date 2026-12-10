<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\User;
use LogicException;

/**
 * Yönetim paneline giriş yapmış personel hesabına tipli erişim.
 *
 * `auth()->user()` iki guard'ın hesap modelini (personel + müşteri hesabı) birlikte
 * döndürebildiğinden servis çağrılarında `User` beklentisini karşılamaz. Panel yalnız
 * personel guard'ı ile açıldığı için burada kullanıcı `User` olarak daraltılır.
 */
final class PanelUser
{
    /** Oturumdaki personel; panel isteğinde her zaman vardır, yoksa programlama hatasıdır. */
    public static function current(): User
    {
        return self::find() ?? throw new LogicException('Panel isteğinde oturum açmış personel bulunamadı.');
    }

    /** Oturumdaki personel; oturum yoksa (ör. kuyruk/komut bağlamı) null. */
    public static function find(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /** Oturumdaki personelin kimliği; oturum yoksa null. */
    public static function id(): ?int
    {
        return self::find()?->getKey();
    }
}
