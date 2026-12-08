<?php

namespace App\Filament\Resources\Cms\Pages\Pages;

use App\Filament\Resources\Cms\Concerns\SavesLocaleRows;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Models\Cms\Page;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePage extends CreateRecord
{
    use SavesLocaleRows;

    protected static string $resource = PageResource::class;

    /** @return list<string> */
    protected function contentFields(): array
    {
        return ['title', 'slug', 'summary', 'blocks'];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $rows = (array) ($data['translations'] ?? []);
        $seo = (array) ($data['seo'] ?? []);
        unset($data['translations'], $data['seo']);

        return $this->guardedWrite(function () use ($data, $rows, $seo): Page {
            $page = Page::query()->create($data);
            $this->persistLocaleState($page, $rows, $seo);

            return $page;
        });
    }
}
