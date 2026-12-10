<?php

namespace App\Models\Cms\Concerns;

use App\Enums\Cms\PublishStatus;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Revision;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Dil başına içerik satırı (`*_translations`) taşıyan ana kayıtlar için ortak okuma yardımcıları.
 * Kullanan sınıf `translations()` ilişkisini ve `isUnavailable()` kuralını bildirir.
 */
trait HasContentTranslations
{
    /**
     * İçeriğin salt-eklemeli sürüm geçmişi (çok biçimli `revisionable` bağı).
     *
     * @return MorphMany<Revision, $this>
     */
    public function revisions(): MorphMany
    {
        return $this->morphMany(Revision::class, 'revisionable');
    }

    /** Verilen dilin içerik satırı; yoksa null. */
    public function translationFor(string $locale): ?ContentTranslation
    {
        $translation = $this->translations()->where('locale', $locale)->first();

        return $translation instanceof ContentTranslation ? $translation : null;
    }

    /** Verilen dilde genel sitede yayımda olan içerik satırı; yoksa null. */
    public function publishedTranslationFor(string $locale): ?ContentTranslation
    {
        if ($this->isUnavailable()) {
            return null;
        }

        $translation = $this->translations()->where('locale', $locale)->published()->first();

        return $translation instanceof ContentTranslation ? $translation : null;
    }

    /** Çizilecek içerik satırı: genel sitede yayımda olan; önizlemede taslak da. Yoksa null (çağıran 404 verir). */
    public function visibleTranslationFor(string $locale, bool $preview): ?ContentTranslation
    {
        return $preview ? $this->translationFor($locale) : $this->publishedTranslationFor($locale);
    }

    /**
     * İçeriğin yayımda olduğu diller (hreflang ve dil değiştirici kaynağı).
     *
     * @return list<string>
     */
    public function publishedLocales(): array
    {
        if ($this->isUnavailable()) {
            return [];
        }

        return array_values($this->translations()->published()->orderBy('locale')->pluck('locale')->all());
    }

    /** Verilen dildeki yayın durumu; satır yoksa null. */
    public function statusIn(string $locale): ?PublishStatus
    {
        return $this->translationFor($locale)?->status;
    }

    /** Herhangi bir dilde yayımlanmış ya da zamanlanmış satırı var mı? (Silmeden önce arşivlenmesi gerekir.) */
    public function hasLiveTranslations(): bool
    {
        return $this->translations()
            ->whereIn('status', [PublishStatus::Published->value, PublishStatus::Scheduled->value])
            ->exists();
    }
}
