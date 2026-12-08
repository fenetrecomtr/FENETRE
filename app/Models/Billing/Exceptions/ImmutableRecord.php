<?php

namespace App\Models\Billing\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Değişmez/salt-ekleme finansal kaydın değiştirilmeye veya silinmeye çalışıldığını bildirir. */
final class ImmutableRecord extends LogicException
{
    public static function deletion(Model $model): self
    {
        return new self(sprintf('%s kaydı silinemez; düzeltme iptal, kredi notu veya ters kayıtla yapılır.', class_basename($model)));
    }

    public static function update(Model $model): self
    {
        return new self(sprintf('%s kaydı salt-eklemedir; güncellenemez, düzeltme yeni bir kayıtla yapılır.', class_basename($model)));
    }

    /** @param  list<string>  $columns */
    public static function columns(Model $model, array $columns): self
    {
        return new self(sprintf('%s kaydında değiştirilemez alanlar: %s.', class_basename($model), implode(', ', $columns)));
    }
}
