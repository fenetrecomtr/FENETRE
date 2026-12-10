<?php

namespace App\Filament\Resources\Users\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\PanelUser;
use App\Models\User;
use App\Services\Users\UserAdministration;
use App\Support\Security\SudoMode;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Kullanıcı oluşturma = davet: hesap açılır, parola belirleme bağlantısı e-postayla gider; parola hiç gösterilmez. */
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        // Davet = hesap/rol üretmek: rol atama izni ve sunucuda doğrulanan sudo (arayüz gizlemesi yetmez).
        Gate::authorize(Permission::UsersAssignRoles->value);

        if (! SudoMode::verify($data)) {
            $this->halt();
        }

        return app(UserAdministration::class)->invite(
            ['name' => $data['name'], 'email' => $data['email'], 'locale' => $data['locale'], 'role' => $data['role']],
            PanelUser::find(),
        );
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()->success()->title(__('users.notifications.invitation_sent'));
    }

    protected function getRedirectUrl(): string
    {
        /** @var User $user */
        $user = $this->getRecord();

        return UserResource::getUrl('view', ['record' => $user]);
    }
}
