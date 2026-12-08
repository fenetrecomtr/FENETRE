<?php

namespace App\Models\Concerns;

use Spatie\Translatable\HasTranslations;

/**
 * Çok dilli alanlar: boş çeviriler kaydedilmez; seçili dilde çeviri yoksa
 * yedek dile düşülür.
 */
trait HasCleanTranslations
{
    use HasTranslations {
        setTranslations as protected setTranslationsWithoutFiltering;
    }

    /** @param  array<string, mixed>  $translations */
    public function setTranslations(string $key, array $translations): self
    {
        return $this->setTranslationsWithoutFiltering(
            $key,
            array_filter($translations, fn ($value): bool => filled($value)),
        );
    }
}
