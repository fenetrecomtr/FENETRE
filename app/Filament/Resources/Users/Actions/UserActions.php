<?php

namespace App\Filament\Resources\Users\Actions;

use App\Auth\Permission;
use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\PanelUser;
use App\Models\User;
use App\Services\Users\UserAdministration;
use App\Support\Security\SudoMode;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Kullanıcı kaydı eylemleri (tablo satırı ve kayıt sayfası için ortak). Eylemler ince katmandır: iş kuralları
 * `UserAdministration` ve `UserProtection` içindedir. Her eylem iki kez korunur:
 *  - arayüzde `visible()` (izin + rütbe + kayıt durumu);
 *  - gövdede `Gate::authorize` + rütbe + sudo doğrulaması; gizli bir eylemin Livewire ile doğrudan çağrılması da reddedilir.
 */
final class UserActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [
            self::changeEmail(),
            self::changeRole(),
            self::toggleActive(),
            self::resendInvitation(),
            self::sendPasswordReset(),
            self::resetMfa(),
            self::revokeSessions(),
            self::delete(),
            self::restore(),
        ];
    }

    /** E-posta değişimi kimlik devralmaya açık olduğundan sudo ister; form alanı salt okunurdur, değişiklik yalnızca buradan yapılır. */
    public static function changeEmail(): Action
    {
        return Action::make('changeEmail')
            ->label(__('users.actions.change_email'))
            ->icon(Heroicon::OutlinedAtSymbol)
            ->modalHeading(__('users.actions.change_email'))
            ->modalDescription(__('users.actions.change_email_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersUpdate, $record))
            ->schema(fn (User $record): array => [
                TextInput::make('email')
                    ->label(__('users.fields.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(table: User::class, ignorable: $record)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : mb_strtolower(trim($state))),
                ...SudoMode::fields(),
            ])
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersUpdate,
                $record,
                $data,
                fn () => app(UserAdministration::class)->changeEmail($record, $data['email'], PanelUser::find()),
                __('users.notifications.email_changed'),
            ));
    }

    public static function changeRole(): Action
    {
        return Action::make('changeRole')
            ->label(__('users.actions.change_role'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->modalHeading(__('users.actions.change_role'))
            ->modalDescription(__('users.actions.change_role_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersAssignRoles, $record) && self::assignableRoles($record) !== [])
            ->schema(fn (User $record): array => [
                Select::make('role')
                    ->label(__('users.fields.role'))
                    ->options(self::assignableRoles($record))
                    ->required()
                    ->native(false),
                ...SudoMode::fields(),
            ])
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersAssignRoles,
                $record,
                $data,
                fn () => app(UserAdministration::class)->changeRole($record, UserRole::from($data['role'])),
                __('users.notifications.role_changed'),
            ));
    }

    public static function toggleActive(): Action
    {
        return Action::make('toggleActive')
            ->label(fn (User $record): string => $record->is_active ? __('users.actions.deactivate') : __('users.actions.activate'))
            ->icon(fn (User $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
            ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => $record->is_active ? __('users.actions.deactivate_description') : __('users.actions.activate_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersToggleActive, $record))
            ->schema(fn (): array => SudoMode::fields())
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersToggleActive,
                $record,
                $data,
                fn () => app(UserAdministration::class)->setActive($record, ! $record->is_active),
                __('users.notifications.active_changed'),
            ));
    }

    public static function resendInvitation(): Action
    {
        return Action::make('resendInvitation')
            ->label(__('users.actions.resend_invitation'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->requiresConfirmation()
            ->modalDescription(__('users.actions.resend_invitation_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersCreate, $record) && $record->isInvitationPending() && $record->is_active)
            ->action(fn (User $record) => self::perform(
                Permission::UsersCreate,
                $record,
                [],
                fn () => app(UserAdministration::class)->resendInvitation($record, PanelUser::find()),
                __('users.notifications.invitation_sent'),
                sudo: false,
            ));
    }

    public static function sendPasswordReset(): Action
    {
        return Action::make('sendPasswordReset')
            ->label(__('users.actions.send_reset'))
            ->icon(Heroicon::OutlinedKey)
            ->requiresConfirmation()
            ->modalDescription(__('users.actions.send_reset_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersResetPassword, $record) && ! $record->isInvitationPending() && $record->is_active)
            ->schema(fn (): array => SudoMode::fields())
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersResetPassword,
                $record,
                $data,
                fn () => app(UserAdministration::class)->sendPasswordReset($record, PanelUser::find()),
                __('users.notifications.reset_sent'),
            ));
    }

    public static function resetMfa(): Action
    {
        return Action::make('resetMfa')
            ->label(__('users.actions.reset_mfa'))
            ->icon(Heroicon::OutlinedDevicePhoneMobile)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('users.actions.reset_mfa_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersResetMfa, $record) && $record->hasMfaEnabled())
            ->schema(fn (): array => SudoMode::fields())
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersResetMfa,
                $record,
                $data,
                fn () => app(UserAdministration::class)->resetMfa($record, PanelUser::find()),
                __('users.notifications.mfa_reset'),
            ));
    }

    public static function revokeSessions(): Action
    {
        return Action::make('revokeSessions')
            ->label(__('users.actions.revoke_sessions'))
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->requiresConfirmation()
            ->modalDescription(__('users.actions.revoke_sessions_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersRevokeSessions, $record))
            ->schema(fn (): array => SudoMode::fields())
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersRevokeSessions,
                $record,
                $data,
                fn () => app(UserAdministration::class)->revokeSessions($record, PanelUser::find()),
                __('users.notifications.sessions_revoked'),
            ));
    }

    public static function delete(): Action
    {
        return Action::make('deleteUser')
            ->label(__('users.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('users.actions.delete_description'))
            ->visible(fn (User $record): bool => self::allowed(Permission::UsersDelete, $record))
            ->schema(fn (): array => SudoMode::fields())
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersDelete,
                $record,
                $data,
                fn () => app(UserAdministration::class)->delete($record),
                __('users.notifications.deleted'),
            ));
    }

    public static function restore(): Action
    {
        return Action::make('restoreUser')
            ->label(__('users.actions.restore'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => $record->trashed() && Gate::allows(Permission::UsersDelete->value) && UserResource::mayManage($record))
            ->schema(fn (): array => SudoMode::fields())
            ->action(fn (User $record, array $data) => self::perform(
                Permission::UsersDelete,
                $record,
                $data,
                fn () => app(UserAdministration::class)->restore($record),
                __('users.notifications.restored'),
            ));
    }

    /** Eylem görünürlüğü: izin var, kayıt yönetilebilir (rütbe, kendi hesabı değil) ve silinmiş değil. */
    private static function allowed(Permission $permission, User $record): bool
    {
        return ! $record->trashed() && Gate::allows($permission->value) && UserResource::mayManage($record);
    }

    /**
     * Rolü seçilebilir roller: aktörün atayabildikleri, hedefin mevcut rolü hariç.
     *
     * @return array<string, string>
     */
    private static function assignableRoles(User $record): array
    {
        return collect(app(UserAdministration::class)->assignableRoles(PanelUser::find()))
            ->reject(fn (UserRole $role): bool => $role === $record->role)
            ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])
            ->all();
    }

    /**
     * Eylem gövdesi: izin, rütbe ve (kritikse) sudo doğrulamasını sunucuda uygular, işlemi çalıştırır, sonucu bildirir.
     *
     * @param  array<string, mixed>  $data
     */
    private static function perform(Permission $permission, User $record, array $data, Closure $operation, string $success, bool $sudo = true): void
    {
        Gate::authorize($permission->value);
        abort_unless(UserResource::mayManage($record), 403);

        if ($sudo && ! SudoMode::verify($data)) {
            return;
        }

        try {
            $operation();
        } catch (AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
    }
}
