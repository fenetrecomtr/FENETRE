<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Dışa açık kimlik: ULID. Veritabanı `id` değeri URL'de ve arayüzde gösterilmez. */
trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(function ($model): void {
            $model->public_id ??= (string) Str::ulid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
