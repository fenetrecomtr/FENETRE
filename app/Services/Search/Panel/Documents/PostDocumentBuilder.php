<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Blog yazısı: her dildeki başlık, özet ve düz metin için ayrı belge. */
final class PostDocumentBuilder extends BaseDocumentBuilder
{
    public function type(): SearchEntityType
    {
        return SearchEntityType::Post;
    }

    public function model(): string
    {
        return Post::class;
    }

    public function query(): Builder
    {
        return Post::query()->with('translations');
    }

    public function relatedModels(): array
    {
        return [PostTranslation::class => 'post'];
    }

    /** @param  Post  $record */
    public function build(Model $record): array
    {
        return array_values($record->translations->map(fn ($translation): SearchDocumentData => new SearchDocumentData(
            type: SearchEntityType::Post,
            publicId: $record->public_id,
            title: $translation->title,
            subtitle: '/'.ltrim((string) $translation->slug, '/'),
            keywords: [$translation->slug, $translation->excerpt],
            requiredPermission: Permission::CmsPostsView->value,
            sourceUpdatedAt: $translation->updated_at,
            locale: $translation->locale,
            body: $this->text($translation->search_text),
        ))->all());
    }
}
