<?php

namespace App\Services\Search\Panel;

use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Filament\Resources\Cms\Posts\PostResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Installation;
use App\Services\Search\SearchEntityType;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

/**
 * Bir kaydın panelde açılacağı adres. Adres her zaman `public_id` ile kurulur (iç `id` URL'de yer almaz) ve yalnız
 * kayıt yüklenip görüntüleme izni doğrulandıktan sonra üretilir. Kurulumun kendi sayfası yoktur: müşterisinin sayfasına gider.
 */
final class EntityUrlResolver
{
    /** Varlık türü => [kaynak, sayfa]. */
    private const TARGETS = [
        'customer' => [CustomerResource::class, 'view'],
        'license' => [LicenseResource::class, 'view'],
        'ticket' => [TicketResource::class, 'view'],
        'order' => [OrderResource::class, 'view'],
        'invoice' => [InvoiceResource::class, 'view'],
        'user' => [UserResource::class, 'view'],
        'page' => [PageResource::class, 'edit'],
        'post' => [PostResource::class, 'edit'],
    ];

    /**
     * Hedef sayfa bir düzenleme sayfası mı? Sayfa/gönderi için salt-görüntüleme sayfası yoktur; yalnız `view`
     * izni olan rol sonuca tıklayınca 403 alırdı. Bu türler yalnız `update` yapabilene gösterilir.
     */
    public function opensEditPage(SearchEntityType $type): bool
    {
        return $type !== SearchEntityType::Installation && self::TARGETS[$type->value][1] === 'edit';
    }

    public function url(SearchEntityType $type, Model $record): ?string
    {
        if ($type === SearchEntityType::Installation) {
            return $record instanceof Installation && $record->customer !== null
                ? $this->resourceUrl(CustomerResource::class, 'view', $record->customer->public_id)
                : null;
        }

        [$resource, $page] = self::TARGETS[$type->value];

        return $this->resourceUrl($resource, $page, (string) $record->getAttribute('public_id'));
    }

    /** @param  class-string<resource>  $resource */
    private function resourceUrl(string $resource, string $page, string $publicId): ?string
    {
        return array_key_exists($page, $resource::getPages()) ? $resource::getUrl($page, ['record' => $publicId]) : null;
    }
}
