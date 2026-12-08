<?php

namespace App\Filament\Resources\Cms\Posts\Pages;

use App\Filament\Resources\Cms\Concerns\PublishesContent;
use App\Filament\Resources\Cms\Concerns\SavesLocaleRows;
use App\Filament\Resources\Cms\Posts\PostResource;
use App\Models\Cms\Post;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPost extends EditRecord
{
    use PublishesContent, SavesLocaleRows;

    protected static string $resource = PostResource::class;

    /** @return list<string> */
    protected function contentFields(): array
    {
        return ['title', 'slug', 'excerpt', 'blocks'];
    }

    protected function getHeaderActions(): array
    {
        return [...$this->publishingActions(), DeleteAction::make(), RestoreAction::make()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $post = $this->getRecord();

        if ($post instanceof Post) {
            $data['tag_ids'] = $post->tags()->pluck('cms_tags.id')->all();
        }

        return $this->withLocaleState($this->contentRecord(), $data);
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $rows = (array) ($data['translations'] ?? []);
        $seo = (array) ($data['seo'] ?? []);
        $tagIds = array_map('intval', (array) ($data['tag_ids'] ?? []));
        unset($data['translations'], $data['seo'], $data['tag_ids']);

        return $this->guardedWrite(function () use ($record, $data, $rows, $seo, $tagIds): Model {
            /** @var Post $record */
            $record->update($data);
            $record->tags()->sync($tagIds);
            $this->persistLocaleState($record, $rows, $seo);

            return $record;
        });
    }

    protected function afterSave(): void
    {
        $this->refreshLocaleState();
    }
}
