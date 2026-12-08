<?php

namespace App\Filament\Resources\Cms\Profiles\Pages;

use App\Filament\Resources\Cms\Concerns\PublishesContent;
use App\Filament\Resources\Cms\Concerns\SavesLocaleRows;
use App\Filament\Resources\Cms\Profiles\CatalogProfileResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCatalogProfile extends EditRecord
{
    use PublishesContent, SavesLocaleRows;

    protected static string $resource = CatalogProfileResource::class;

    protected function titleField(): string
    {
        return 'headline';
    }

    /** @return list<string> */
    protected function contentFields(): array
    {
        return ['headline', 'slug', 'tagline', 'summary', 'features', 'blocks'];
    }

    protected function getHeaderActions(): array
    {
        return $this->publishingActions();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->withLocaleState($this->contentRecord(), $data);
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $rows = (array) ($data['translations'] ?? []);
        $seo = (array) ($data['seo'] ?? []);

        return $this->guardedWrite(function () use ($record, $rows, $seo): Model {
            $this->persistLocaleState($this->contentRecord(), $rows, $seo);

            return $record;
        });
    }

    protected function afterSave(): void
    {
        $this->refreshLocaleState();
    }
}
