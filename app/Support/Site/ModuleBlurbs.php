<?php

namespace App\Support\Site;

use App\Enums\Cms\CatalogSubject;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use Illuminate\Support\Str;

/**
 * Modüller dizinindeki kartlar için kısa açıklama: modülün kendi açıklaması boşsa yayımlanmış tanıtım profilinin
 * özeti kullanılır. Metin düz yazıya indirilir ve SEO açıklama uzunluğuna (160 karakter) kısaltılır.
 */
final class ModuleBlurbs
{
    /** Kart açıklamasının üst sınırı (karakter); meta açıklama uzunluğuyla aynıdır. */
    public const MAX_LENGTH = 160;

    /**
     * Modül kimliği => kısa açıklama. Özeti olmayan ya da yayımlanmamış profiller sonuçta yer almaz.
     *
     * @param  list<int>  $moduleIds
     * @return array<int, string>
     */
    public function for(array $moduleIds, string $locale): array
    {
        if ($moduleIds === []) {
            return [];
        }

        $profiles = CatalogProfile::query()
            ->where('profilable_type', CatalogSubject::Module->value)
            ->whereIn('profilable_id', $moduleIds)
            ->pluck('profilable_id', 'id');

        $summaries = CatalogProfileTranslation::query()
            ->published()
            ->where('locale', $locale)
            ->whereIn('profile_id', $profiles->keys())
            ->where('summary', '!=', '')
            ->pluck('summary', 'profile_id');

        $blurbs = [];

        foreach ($summaries as $profileId => $summary) {
            $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $summary)));

            if ($text !== '') {
                $blurbs[(int) $profiles[$profileId]] = Str::limit($text, self::MAX_LENGTH, '...', preserveWords: true);
            }
        }

        return $blurbs;
    }
}
