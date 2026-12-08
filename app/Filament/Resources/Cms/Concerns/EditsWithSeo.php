<?php

namespace App\Filament\Resources\Cms\Concerns;

use App\Filament\Forms\Cms\SeoState;
use Illuminate\Database\Eloquent\Model;

/**
 * Dil satırı tutmayan içeriklerin (kategori, etiket, yazar) düzenleme sayfası: çok dilli (JSON) alanları tüm
 * dilleriyle yükler, SEO satırlarını forma ekler ve kayıtla birlikte tek işlemde yazar.
 */
trait EditsWithSeo
{
    use GuardsContentErrors;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if (method_exists($record, 'getTranslations')) {
            foreach ((array) ($record->translatable ?? []) as $attribute) {
                $data[$attribute] = $record->getTranslations($attribute);
            }
        }

        $record->loadMissing('seo');
        $data['seo'] = SeoState::fill($record);

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $seo = (array) ($data['seo'] ?? []);
        unset($data['seo']);

        return $this->guardedWrite(function () use ($record, $data, $seo): Model {
            $record->update($data);
            SeoState::persist($record, $seo);

            return $record;
        });
    }

    protected function afterSave(): void
    {
        $this->getRecord()->unsetRelation('seo');
        $this->refreshFormData(['seo']);
    }
}
