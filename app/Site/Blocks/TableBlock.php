<?php

namespace App\Site\Blocks;

use Closure;

/** Basit tablo: başlık satırı + satırlar. */
final class TableBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-table-cells';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('caption', max: 160),
            BlockField::stringList('header', required: true, max: 8, itemMax: 80),
            BlockField::repeater('rows', [BlockField::stringList('cells', required: true, max: 8, itemMax: 200)], min: 1, max: 50),
        ];
    }

    /**
     * Genel kurallara ek olarak hiçbir satır başlıktan fazla hücre taşıyamaz; aksi halde fazla hücreler
     * çizimde sessizce atılırdı.
     */
    public function rules(array $state = []): array
    {
        $rules = parent::rules($state);
        $columns = count((array) ($state['header'] ?? []));

        $rules['rows.*.cells'][] = function (string $attribute, mixed $value, Closure $fail) use ($columns): void {
            if (is_array($value) && count($value) > $columns) {
                $fail(__('cms.errors.table_cells_exceed_header', ['max' => $columns]));
            }
        };

        return $rules;
    }
}
