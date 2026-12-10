<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Müşteri: ad, yasal ad, e-posta, telefon, vergi numarası, şehir ve kişi bilgileriyle bulunur. */
final class CustomerDocumentBuilder extends BaseDocumentBuilder
{
    /** Aranabilir kişi sayısı üst sınırı (çok kişili kuruluşlarda belge şişmesin). */
    private const CONTACT_LIMIT = 20;

    public function type(): SearchEntityType
    {
        return SearchEntityType::Customer;
    }

    public function model(): string
    {
        return Customer::class;
    }

    public function query(): Builder
    {
        return Customer::query()->with('contacts');
    }

    public function watchedAttributes(): array
    {
        return ['name', 'legal_name', 'email', 'phone', 'tax_number', 'city', 'website'];
    }

    public function relatedModels(): array
    {
        return [CustomerContact::class => 'customer'];
    }

    /** @param  Customer  $record */
    public function build(Model $record): array
    {
        // Yeniden dizinlemede ilişki önceden yüklüdür (N+1 yok); tek kayıt eşzamanlamasında sınırlı sorgu atılır.
        $contacts = $record->relationLoaded('contacts')
            ? $record->contacts->take(self::CONTACT_LIMIT)
            : $record->contacts()->limit(self::CONTACT_LIMIT)->get();

        return [new SearchDocumentData(
            type: SearchEntityType::Customer,
            publicId: $record->public_id,
            title: $record->name,
            subtitle: $this->text(implode(' · ', array_filter([$record->city, $record->email]))),
            keywords: [
                $record->legal_name, $record->email, $record->phone, $record->tax_number, $record->city, $record->website,
                ...$contacts->flatMap(fn ($contact): array => [$contact->name, $contact->email, $contact->phone])->all(),
            ],
            requiredPermission: Permission::CustomersView->value,
            sourceUpdatedAt: $record->updated_at,
        )];
    }
}
