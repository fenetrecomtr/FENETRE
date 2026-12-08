<?php

namespace App\Filament\Resources\Api\ApiTokens\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Api\ApiTokens\ApiTokenResource;
use App\Models\User;
use App\Services\Api\TokenService;
use App\Support\Security\SudoMode;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ManageApiTokens extends ManageRecords
{
    protected static string $resource = ApiTokenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('api.tokens.actions.create'))
                ->modalHeading(__('api.tokens.actions.create'))
                ->createAnother(false)
                ->successNotification(null)
                ->using(function (array $data): Model {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User, 403);
                    Gate::authorize(Permission::ApiTokensCreate->value);

                    if (! SudoMode::verify($data)) {
                        throw new Halt;
                    }

                    $owner = $this->resolveOwner($actor, $data['owner_id'] ?? null);

                    try {
                        $issued = app(TokenService::class)->issue(
                            $owner,
                            (string) $data['name'],
                            array_values((array) $data['scopes']),
                            (int) $data['days'],
                            array_values((array) ($data['ip_allowlist'] ?? [])),
                            $data['description'] ?? null,
                            $actor,
                        );
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        throw new Halt;
                    }

                    ApiTokenResource::announce($issued);

                    return $issued->token;
                }),
        ];
    }

    /** Başkası adına jeton yalnız `api_tokens.create_for_others` ile ve aktörün rütbesini aşmayan hesaba açılır; yetkisiz seçim sessizce kendisine dönmez, reddedilir. */
    private function resolveOwner(User $actor, mixed $ownerId): User
    {
        if ($ownerId === null || (int) $ownerId === (int) $actor->getKey()) {
            return $actor;
        }

        Gate::authorize(Permission::ApiTokensCreateForOthers->value);

        $owner = User::query()->where('is_active', true)->findOrFail((int) $ownerId);

        // Yetki yükseltme yok: jeton, aktörden daha yüksek rütbeli bir hesabın yetkileriyle açılamaz.
        abort_if($owner->role->rank() > $actor->role->rank(), 403);

        return $owner;
    }
}
