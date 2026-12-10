<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\Billing\Order;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Sipariş: sipariş numarası ve fatura adı/e-postasıyla bulunur. Sağlayıcı referansları dizine girmez. */
final class OrderDocumentBuilder extends BaseDocumentBuilder
{
    public function type(): SearchEntityType
    {
        return SearchEntityType::Order;
    }

    public function model(): string
    {
        return Order::class;
    }

    public function query(): Builder
    {
        return Order::query()->with('customer:id,name');
    }

    public function watchedAttributes(): array
    {
        return ['number', 'total', 'currency', 'bill_name', 'bill_email', 'customer_id'];
    }

    /** @param  Order  $record */
    public function build(Model $record): array
    {
        return [new SearchDocumentData(
            type: SearchEntityType::Order,
            publicId: $record->public_id,
            // Numarasız (taslak) kayıt boş başlıkla dizine girmesin.
            title: (string) ($record->number ?? $record->bill_name ?? $record->public_id),
            subtitle: $this->text(implode(' · ', array_filter([$record->customer?->name, $record->money()->format((string) config('app.locale'))]))),
            keywords: [$record->number, $record->customer?->name, $record->bill_name, $record->bill_email],
            requiredPermission: Permission::OrdersView->value,
            sourceUpdatedAt: $record->updated_at,
        )];
    }
}
