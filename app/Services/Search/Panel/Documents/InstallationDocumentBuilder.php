<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\Installation;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Kurulum: etiket ve alan adıyla bulunur; sonuç müşteri sayfasına gider. */
final class InstallationDocumentBuilder extends BaseDocumentBuilder
{
    public function type(): SearchEntityType
    {
        return SearchEntityType::Installation;
    }

    public function model(): string
    {
        return Installation::class;
    }

    public function query(): Builder
    {
        return Installation::query()->with('customer');
    }

    public function watchedAttributes(): array
    {
        return ['label', 'domain', 'customer_id'];
    }

    /** @param  Installation  $record */
    public function build(Model $record): array
    {
        return [new SearchDocumentData(
            type: SearchEntityType::Installation,
            publicId: $record->public_id,
            title: $record->label !== '' ? $record->label : (string) $record->domain,
            subtitle: $this->text(implode(' · ', array_filter([$record->domain, $record->customer?->name]))),
            keywords: [$record->domain, $record->customer?->name],
            requiredPermission: Permission::CustomersView->value,
            sourceUpdatedAt: $record->updated_at,
        )];
    }
}
