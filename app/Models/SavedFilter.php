<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Kullanıcının bir listeye adla kaydettiği filtre seti.
 *
 * Kayıtlar yalnızca sahibine görünür; erişim her zaman `ownedBy()` kapsamıyla daraltılır.
 *
 * @property array<string, mixed> $filters
 */
#[Fillable(['user_id', 'scope', 'name', 'filters'])]
class SavedFilter extends Model
{
    use HasPublicId;

    /** Bir kullanıcının tek listede tutabileceği en çok kayıtlı filtre sayısı. */
    public const MAX_PER_USER = 50;

    /** `filters` JSON'unun en büyük boyutu (bayt). Livewire durumu istemci kontrollüdür. */
    public const MAX_FILTERS_BYTES = 16384;

    /**
     * Filtre setini kullanıcı ve liste için ada göre kaydeder (aynı ad varsa günceller).
     *
     * @param  array<string, mixed>  $filters
     *
     * @throws ValidationException Kayıt sayısı ya da boyut sınırı aşıldığında.
     */
    public static function store(int|string $userId, string $scope, string $name, array $filters): self
    {
        if (strlen((string) json_encode($filters)) > self::MAX_FILTERS_BYTES) {
            throw ValidationException::withMessages(['name' => __('filters.too_large')]);
        }

        $exists = self::ownedBy($userId, $scope)->where('name', $name)->exists();

        if (! $exists && self::ownedBy($userId, $scope)->count() >= self::MAX_PER_USER) {
            throw ValidationException::withMessages(['name' => __('filters.limit_reached', ['max' => self::MAX_PER_USER])]);
        }

        return self::updateOrCreate(['user_id' => $userId, 'scope' => $scope, 'name' => $name], ['filters' => $filters]);
    }

    protected function casts(): array
    {
        return ['filters' => 'array'];
    }

    /**
     * @param  Builder<SavedFilter>  $query
     * @return Builder<SavedFilter>
     */
    public function scopeOwnedBy(Builder $query, int|string|null $userId, string $scope): Builder
    {
        return $query->where('user_id', $userId)->where('scope', $scope);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
