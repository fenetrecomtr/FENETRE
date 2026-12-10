<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\Security\ActiveSessions;
use App\Support\Security\SecurityLog;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

/**
 * Profil sayfası: ad, e-posta, parola, arayüz dili ve açık oturumlar.
 *
 * E-posta veya parola değişimi mevcut parolayı ister (Filament'in `currentPassword` alanı; çalınmış açık oturum
 * hesabı kalıcı devralamasın). Yeni e-posta adresi, adrese giden bağlantıyla doğrulanana kadar etkinleşmez
 * (panelde `emailChangeVerification`); doğrulanınca `FinalizeEmailChange` güvenlik adımlarını işletir. Parola
 * değişince diğer oturumlar kapanır, sudo penceresi sıfırlanır ve olay güvenlik günlüğüne yazılır.
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            Select::make('locale')
                ->label(__('profile.locale'))
                ->options(config('locales.supported'))
                ->required()
                ->in(array_keys(config('locales.supported'))),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
            $this->sessionsSection(),
        ]);
    }

    /** Kaydedilen dil tercihi aynı oturumda hemen uygulanır; parola değiştiyse güvenlik adımları işler. */
    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->getUser();

        app()->setLocale($user->locale);

        if (! $user->wasChanged('password')) {
            return;
        }

        SudoMode::forget();
        ActiveSessions::revokeOthers($user, session()->getId());
        SecurityLog::security('password_changed', $user);
    }

    /** "Etkin Oturumlarım": açık oturum listesi ve "Diğer Oturumları Kapat" eylemi (parola doğrulamalı). */
    private function sessionsSection(): Section
    {
        return Section::make(__('profile.sessions.title'))->schema([
            View::make('auth.profile-sessions')->viewData(fn (): array => [
                'sessions' => ActiveSessions::for($this->currentUser(), session()->getId()),
            ]),
            Actions::make([$this->revokeOthersAction()]),
        ]);
    }

    private function revokeOthersAction(): Action
    {
        return Action::make('revokeOtherSessions')
            ->label(__('profile.sessions.revoke_others'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('profile.sessions.revoke_others_description'))
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (array $data): void {
                if (! SudoMode::verify($data)) {
                    return;
                }

                $user = $this->currentUser();
                $closed = ActiveSessions::revokeOthers($user, session()->getId());

                SecurityLog::security('sessions_revoked', $user, ['count' => $closed, 'self_service' => true]);

                Notification::make()->success()->title(__('profile.sessions.revoked'))->send();
            });
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = $this->getUser();

        return $user;
    }
}
