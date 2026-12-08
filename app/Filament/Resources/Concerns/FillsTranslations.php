<?php

namespace App\Filament\Resources\Concerns;

/** Düzenleme formunu doldururken çok dilli alanları tüm dilleriyle yükler. */
trait FillsTranslations
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if (! method_exists($record, 'getTranslatableAttributes') || ! method_exists($record, 'getTranslations')) {
            return $data;
        }

        foreach ($record->getTranslatableAttributes() as $attribute) {
            $data[$attribute] = $record->getTranslations($attribute);
        }

        return $data;
    }
}
