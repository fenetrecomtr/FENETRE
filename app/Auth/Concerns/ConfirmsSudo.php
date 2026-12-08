<?php

namespace App\Auth\Concerns;

use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;

/**
 * Livewire sayfalarında "parola doğrulaması gerektiren" işlemler için sudo modalı. Sayfa, sudo penceresi
 * kapalıyken kritik bir işleme başlandığında `ensureSudo('yöntem')` çağırır: yöntem adı sunucuda saklanır,
 * parola modalı açılır ve doğrulama başarılıysa işlem aynı yöntemle yeniden çalıştırılır.
 *
 * Güvenlik kararı sayfa yöntemlerinin kendisindedir (pencere kapalıyken kritik değişiklik asla yazılmaz);
 * modal yalnızca kullanıcı deneyimidir. Yeniden çalıştırılacak yöntem adı kilitlidir, istemci değiştiremez.
 */
trait ConfirmsSudo
{
    /** Parola doğrulaması sonrası yeniden çalıştırılacak yöntem. */
    #[Locked]
    public ?string $sudoRetry = null;

    /** Pencere açıksa `true`; değilse parola modalını açar ve `false` döner (çağıran işlemi sürdürmez). */
    protected function ensureSudo(string $retryMethod): bool
    {
        if (SudoMode::isActive()) {
            return true;
        }

        $this->sudoRetry = $retryMethod;
        $this->mountAction('confirmSudo');

        return false;
    }

    public function confirmSudoAction(): Action
    {
        return Action::make('confirmSudo')
            ->label(__('security.sudo.title'))
            ->icon(Heroicon::OutlinedLockClosed)
            ->modalHeading(__('security.sudo.title'))
            ->modalDescription(__('security.sudo.description'))
            ->modalSubmitActionLabel(__('security.sudo.confirm'))
            ->schema([
                TextInput::make('sudo_password')
                    ->label(__('security.sudo.password'))
                    ->password()
                    ->revealable()
                    ->required()
                    ->autocomplete('current-password'),
            ])
            ->action(function (array $data, Action $action): void {
                if (! SudoMode::verify($data)) {
                    $action->halt();

                    return;
                }

                $method = $this->sudoRetry;
                $this->sudoRetry = null;

                if ($method !== null) {
                    $this->{$method}();
                } else {
                    Notification::make()->success()->title(__('security.sudo.confirmed'))->send();
                }
            });
    }
}
