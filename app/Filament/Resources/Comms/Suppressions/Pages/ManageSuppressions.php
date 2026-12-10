<?php

namespace App\Filament\Resources\Comms\Suppressions\Pages;

use App\Auth\Permission;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\SuppressionReason;
use App\Filament\Resources\Comms\Suppressions\SuppressionResource;
use App\Filament\Support\PanelUser;
use App\Services\Comms\SuppressionService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class ManageSuppressions extends ManageRecords
{
    protected static string $resource = SuppressionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('comms_panel.suppressions.actions.add'))
                ->using(function (array $data): Model {
                    Gate::authorize(Permission::MessageSuppressionsManage->value);

                    return app(SuppressionService::class)->suppress(
                        MessageChannel::from($data['channel']),
                        $data['address'],
                        SuppressionReason::Manual,
                        note: $data['note'] ?? null,
                        userId: PanelUser::id(),
                    );
                }),
        ];
    }
}
