<?php

namespace App\Filament\Resources\Support\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Modal düzenleme formlarında (`ManageRecords`) çok dilli alanları tüm dilleriyle doldurur.
 * Tam sayfa düzenleme için `FillsTranslations` kullanılır; bu sınıf `mutateRecordDataUsing` içindir.
 */
final class TranslatedRecordData
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function fill(Model $record, array $data): array
    {
        if (! method_exists($record, 'getTranslatableAttributes') || ! method_exists($record, 'getTranslations')) {
            return $data;
        }

        foreach ($record->getTranslatableAttributes() as $attribute) {
            $data[$attribute] = $record->getTranslations($attribute);
        }

        return $data;
    }
}
