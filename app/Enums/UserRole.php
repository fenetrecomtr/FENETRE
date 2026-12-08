<?php

namespace App\Enums;

/**
 * Yönetim paneli rolleri. Bir kullanıcının tek rolü vardır; rolün izinleri
 * kod içinde (`App\Auth\RolePermissions`) tanımlıdır, veritabanında rol/izin tablosu yoktur.
 */
enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Editor = 'editor';
    case Support = 'support';
    case Viewer = 'viewer';

    /** Arayüz dilinde rol adı. */
    public function label(): string
    {
        return __('permissions.roles.'.$this->value.'.label');
    }

    /** Arayüz dilinde rolün kısa açıklaması. */
    public function description(): string
    {
        return __('permissions.roles.'.$this->value.'.description');
    }

    /**
     * Rütbe: yalnızca "kim kimi yönetebilir" kararında kullanılır; yetki yerine geçmez.
     * Aynı veya daha yüksek rütbeli hesaba müdahale edilemez.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Owner => 50,
            self::Admin => 40,
            self::Editor, self::Support => 20,
            self::Viewer => 10,
        };
    }

    /** Kullanıcı yönetebilen, yüksek etkili roller (Sahip, Yönetici); varsayılan olarak MFA zorunludur. */
    public function isPrivileged(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }
}
