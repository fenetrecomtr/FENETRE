<?php

namespace Database\Seeders;

use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Support\Cms\SeedPageBlocks;
use App\Support\Cms\SeedText;
use App\Support\Lang\Locales;
use Illuminate\Database\Seeder;

/**
 * Genel sık sorulan sorular grubunu ve sorularını 5 dilde oluşturur. Grup zaten varsa (tohumlanmış ya da editör
 * yönetiyorsa) hiçbir şey eklenmez. İlk dört soru ana sayfada öne çıkarılır.
 */
class CmsFaqSeeder extends Seeder
{
    /** Ana sayfada gösterilen öne çıkan soru sayısı. */
    private const FEATURED = 4;

    public function run(SeedText $text): void
    {
        if (FaqGroup::query()->where('key', SeedPageBlocks::FAQ_GROUP)->exists()) {
            return;
        }

        $locales = Locales::codes();

        $group = new FaqGroup(['key' => SeedPageBlocks::FAQ_GROUP, 'sort_order' => 1, 'is_active' => true]);
        $group->setTranslations('name', $this->perLocale($locales, fn (string $locale): string => $text->get('cms_seed.faq.group_name', $locale)));
        $group->save();

        $itemsByLocale = [];

        foreach ($locales as $locale) {
            $itemsByLocale[$locale] = array_values($text->group('cms_seed.faq.items', $locale));
        }

        foreach (array_keys($itemsByLocale[config('locales.source')]) as $index) {
            $item = new FaqItem(['group_id' => $group->getKey(), 'sort_order' => $index + 1, 'is_featured' => $index < self::FEATURED, 'is_active' => true]);
            $item->setTranslations('question', $this->perLocale($locales, fn (string $locale): string => $itemsByLocale[$locale][$index]['question']));
            $item->setTranslations('answer', $this->perLocale($locales, fn (string $locale): string => $itemsByLocale[$locale][$index]['answer']));
            $item->save();
        }
    }

    /**
     * @param  list<string>  $locales
     * @param  callable(string): string  $value
     * @return array<string, string>
     */
    private function perLocale(array $locales, callable $value): array
    {
        return array_combine($locales, array_map($value, $locales));
    }
}
