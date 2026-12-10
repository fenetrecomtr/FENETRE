<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Lisans: anahtar ipucu (`key_hint`), müşteri adı ve bağlı alan adlarıyla bulunur. Ham anahtar (`key`) ve özeti
 * (`key_hash`) ASLA okunmaz: bu sınıf onları seçmez bile.
 */
final class LicenseDocumentBuilder extends BaseDocumentBuilder
{
    /** Aranabilir alan adı sayısı üst sınırı. */
    private const DOMAIN_LIMIT = 20;

    public function type(): SearchEntityType
    {
        return SearchEntityType::License;
    }

    public function model(): string
    {
        return License::class;
    }

    public function query(): Builder
    {
        return License::query()->select(['id', 'public_id', 'customer_id', 'plan_id', 'key_hint', 'status', 'updated_at'])->with(['customer:id,name', 'activations' => fn ($query) => $query->select(['id', 'license_id', 'domain'])->whereNotNull('domain')]);
    }

    public function watchedAttributes(): array
    {
        return ['key_hint', 'customer_id'];
    }

    public function relatedModels(): array
    {
        return [LicenseActivation::class => 'license'];
    }

    /** @param  License  $record */
    public function build(Model $record): array
    {
        // Yeniden dizinlemede etkinleştirmeler önceden yüklüdür (N+1 yok); tek kayıt eşzamanlamasında sınırlı sorgu atılır.
        $domains = array_values($record->relationLoaded('activations')
            ? $record->activations->pluck('domain')->take(self::DOMAIN_LIMIT)->all()
            : $record->activations()->whereNotNull('domain')->limit(self::DOMAIN_LIMIT)->pluck('domain')->all());

        return [new SearchDocumentData(
            type: SearchEntityType::License,
            publicId: $record->public_id,
            title: (string) $record->key_hint,
            subtitle: $this->text($record->customer?->name),
            keywords: [$record->key_hint, $record->customer?->name, ...$domains],
            requiredPermission: Permission::LicensesView->value,
            sourceUpdatedAt: $record->updated_at,
        )];
    }
}
