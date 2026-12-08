<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/**
 * Rakam şeridi: değer + etiket (2-6 öğe), isteğe bağlı birim, açıklama ve toplam satırı. Değerlerin doğruluğu editörün
 * sorumluluğundadır.
 */
final class StatsBlock extends Block
{
    private const TOTAL = ['total_label', 'total_value', 'total_unit', 'total_note'];

    public function icon(): string
    {
        return 'heroicon-o-chart-bar';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::repeater('items', [BlockField::text('value', required: true, max: 30), BlockField::text('label', required: true, max: 80), BlockField::text('unit', max: 20), BlockField::text('note', max: 160)], min: 2, max: 6),
            BlockField::text('total_label', max: 80),
            BlockField::text('total_value', max: 30),
            BlockField::text('total_unit', max: 20),
            BlockField::text('total_note', max: 160),
        ];
    }

    /** Toplam satırının herhangi bir alanı doluysa etiketi ve değeri zorunludur. */
    public function rules(array $state = []): array
    {
        $rules = parent::rules($state);

        foreach (['total_label', 'total_value'] as $field) {
            $rules[$field][] = 'required_with:'.implode(',', array_diff(self::TOTAL, [$field]));
        }

        return $rules;
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }
}
