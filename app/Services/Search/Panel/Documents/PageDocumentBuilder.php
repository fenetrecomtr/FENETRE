<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Genel site sayfası: her dildeki başlık/adres için ayrı belge (sonuç yönetici dilinde önce gelir). */
final class PageDocumentBuilder extends BaseDocumentBuilder
{
    public function type(): SearchEntityType
    {
        return SearchEntityType::Page;
    }

    public function model(): string
    {
        return Page::class;
    }

    public function query(): Builder
    {
        return Page::query()->with('translations');
    }

    public function relatedModels(): array
    {
        return [PageTranslation::class => 'page'];
    }

    /** @param  Page  $record */
    public function build(Model $record): array
    {
        return array_values($record->translations->map(fn ($translation): SearchDocumentData => new SearchDocumentData(
            type: SearchEntityType::Page,
            publicId: $record->public_id,
            title: $translation->title,
            subtitle: '/'.ltrim((string) $translation->slug, '/'),
            keywords: [$translation->slug, $record->key, $translation->summary],
            requiredPermission: Permission::CmsPagesView->value,
            sourceUpdatedAt: $translation->updated_at,
            locale: $translation->locale,
        ))->all());
    }
}
