<?php

namespace App\Filament\Resources\Billing\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Kayıtları panelden doğrudan oluşturulmayan, düzenlenmeyen ve silinmeyen kaynaklar için ortak kural.
 * Değişiklik yalnızca ilgili servisi çağıran eylemlerle (iade, iptal, kredi notu ...) yapılır.
 */
trait IsReadOnlyResource
{
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
