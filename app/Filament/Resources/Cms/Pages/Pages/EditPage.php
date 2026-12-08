<?php

namespace App\Filament\Resources\Cms\Pages\Pages;

use App\Filament\Resources\Cms\Concerns\PublishesContent;
use App\Filament\Resources\Cms\Concerns\SavesLocaleRows;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Models\Cms\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPage extends EditRecord
{
    use PublishesContent, SavesLocaleRows;

    protected static string $resource = PageResource::class;

    /** @return list<string> */
    protected function contentFields(): array
    {
        return ['title', 'slug', 'summary', 'blocks'];
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->publishingActions(),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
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
        unset($data['translations'], $data['seo']);

        return $this->guardedWrite(function () use ($record, $data, $rows, $seo): Model {
            /** @var Page $record */
            $record->update($data);
            $this->persistLocaleState($record, $rows, $seo);

            return $record;
        });
    }

    protected function afterSave(): void
    {
        $this->refreshLocaleState();
    }
}
