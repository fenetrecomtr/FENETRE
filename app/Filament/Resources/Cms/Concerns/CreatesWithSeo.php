<?php

namespace App\Filament\Resources\Cms\Concerns;

use App\Filament\Forms\Cms\SeoState;
use Illuminate\Database\Eloquent\Model;

/** Dil satırı tutmayan içeriklerin (kategori, etiket, yazar) oluşturma sayfası: kayıt ve SEO satırları tek işlemde yazılır. */
trait CreatesWithSeo
{
    use GuardsContentErrors;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $seo = (array) ($data['seo'] ?? []);
        unset($data['seo']);

        return $this->guardedWrite(function () use ($data, $seo): Model {
            $record = $this->getModel()::query()->create($data);
            SeoState::persist($record, $seo);

            return $record;
        });
    }
}
