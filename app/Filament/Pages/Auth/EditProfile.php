<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Notifications\Users\EmailChanged;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Profil sayfası: ad, e-posta, parola, arayüz dili ve açık oturumlar.
 *
 * E-posta veya parola değişimi mevcut parolayı ister (Filament'in `currentPassword` alanı; çalınmış açık oturum
 * hesabı kalıcı devralamasın). Değişimden sonra diğer oturumlar kapanır, sudo penceresi sıfırlanır ve olay
 * güvenlik günlüğüne yazılır; e-posta değiştiyse eski adrese bildirim gider.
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

    /** Kaydedilen dil tercihi aynı oturumda hemen uygulanır; kimlik bilgisi değiştiyse güvenlik adımları işler. */
    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->getUser();

        app()->setLocale($user->locale);

        $passwordChanged = $user->wasChanged('password');
        $emailChanged = $user->wasChanged('email');
        // Eski adres, sonraki kayıtlar `previous` değerlerini sıfırlamadan önce okunur.
        $previousEmail = (string) ($user->getPrevious()['email'] ?? '');

        if (! $passwordChanged && ! $emailChanged) {
            return;
        }

        SudoMode::forget();
        ActiveSessions::revokeOthers($user, session()->getId());

        if ($passwordChanged) {
            SecurityLog::security('password_changed', $user);
        }

        if ($emailChanged) {
            $this->handleEmailChange($user, $previousEmail);
        }
    }

    /** Bekleyen bağlantı belirteçleri eski adresle birlikte silinir ve eski adrese haber verilir. */
    private function handleEmailChange(User $user, string $previous): void
    {
        SecurityLog::security('email_changed', $user);

        if ($previous === '') {
            return;
        }

        foreach (['password_reset_tokens', 'invitation_tokens'] as $table) {
            DB::table($table)->where('email', $previous)->delete();
        }

        NotificationFacade::route('mail', $previous)->notify((new EmailChanged)->locale($user->preferredLocale()));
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
