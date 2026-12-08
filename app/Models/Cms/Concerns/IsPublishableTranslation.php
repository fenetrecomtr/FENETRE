<?php

namespace App\Models\Cms\Concerns;

use App\Enums\Cms\PublishStatus;
use App\Site\Exceptions\StaleContentException;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Dil başına içerik satırının yayın alanları: durum, yayın/zamanlama tarihleri ve iyimser kilit.
 * `lock_version`, içerik her güncellendiğinde kendiliğinden artar; form eski sürümle kaydedilmeye
 * çalışılırsa `assertFresh()` çakışmayı bildirir.
 */
trait IsPublishableTranslation
{
    public static function bootIsPublishableTranslation(): void
    {
        static::saving(function ($translation): void {
            if (! array_key_exists($translation->locale, config('locales.supported'))) {
                throw new InvalidArgumentException(__('cms.errors.unsupported_locale', ['locale' => (string) $translation->locale]));
            }
        });

        static::updating(function ($translation): void {
            if (! $translation->isDirty('lock_version')) {
                $translation->lock_version = (int) $translation->getOriginal('lock_version') + 1;
            }
        });
    }

    public function initializeIsPublishableTranslation(): void
    {
        $this->attributes['lock_version'] ??= 1;

        $this->mergeCasts([
            'status' => PublishStatus::class,
            'blocks' => 'array',
            'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'content_updated_at' => 'datetime',
            'lock_version' => 'integer',
        ]);
    }

    /**
     * Genel sitede görünen satırlar: yayımlanmış ve yayın anı gelmiş.
     *
     * @param  Builder<static>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value)
            ->where(fn (Builder $inner) => $inner->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * Zamanlanmış ve yayın anı gelmiş satırlar (yayımlayıcı iş bunları işler).
     *
     * @param  Builder<static>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('status', PublishStatus::Scheduled->value)->where('scheduled_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    public function assertFresh(?int $expectedLockVersion): void
    {
        if ($expectedLockVersion !== null && $expectedLockVersion !== $this->lock_version) {
            throw new StaleContentException($this, $expectedLockVersion);
        }
    }
}
