<?php

namespace App\Filament\Resources\Cms\Posts\Pages;

use App\Filament\Resources\Cms\Concerns\SavesLocaleRows;
use App\Filament\Resources\Cms\Posts\PostResource;
use App\Models\Cms\Post;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePost extends CreateRecord
{
    use SavesLocaleRows;

    protected static string $resource = PostResource::class;

    /** @return list<string> */
    protected function contentFields(): array
    {
        return ['title', 'slug', 'excerpt', 'blocks'];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $rows = (array) ($data['translations'] ?? []);
        $seo = (array) ($data['seo'] ?? []);
        $tagIds = array_map('intval', (array) ($data['tag_ids'] ?? []));
        unset($data['translations'], $data['seo'], $data['tag_ids']);

        return $this->guardedWrite(function () use ($data, $rows, $seo, $tagIds): Post {
            $post = Post::query()->create($data);
            $post->tags()->sync($tagIds);
            $this->persistLocaleState($post, $rows, $seo);

            return $post;
        });
    }
}
