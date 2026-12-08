<?php

namespace App\Filament\Resources\Api\WebhookEndpoints\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Api\WebhookEndpoints\WebhookEndpointResource;
use App\Services\Webhooks\UnsafeWebhookUrl;
use App\Services\Webhooks\WebhookEndpointService;
use App\Support\Security\SudoMode;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ManageWebhookEndpoints extends ManageRecords
{
    protected static string $resource = WebhookEndpointResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('api.webhooks.actions.create'))
                ->modalHeading(__('api.webhooks.actions.create'))
                ->createAnother(false)
                ->successNotification(null)
                ->using(function (array $data): Model {
                    Gate::authorize(Permission::WebhooksCreate->value);

                    if (! SudoMode::verify($data)) {
                        throw new Halt;
                    }

                    try {
                        [$endpoint, $secret] = app(WebhookEndpointService::class)->create(
                            ['name' => $data['name'], 'url' => $data['url'], 'description' => $data['description'] ?? null],
                            array_values((array) $data['events']),
                        );
                    } catch (InvalidArgumentException|UnsafeWebhookUrl $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        throw new Halt;
                    }

                    WebhookEndpointResource::announceSecret($secret);

                    return $endpoint;
                }),
        ];
    }
}
