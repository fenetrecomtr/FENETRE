<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kaydı oluşturan ve son güncelleyen yöneticiyi otomatik yazar. */
trait TracksAuthors
{
    protected static function bootTracksAuthors(): void
    {
        static::creating(function ($model): void {
            $model->created_by ??= auth()->id();
            $model->updated_by ??= auth()->id();
        });

        static::updating(function ($model): void {
            $model->updated_by = auth()->id() ?? $model->updated_by;
        });
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
