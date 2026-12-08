<?php

namespace App\Filament\Resources\Support\Tickets;

use BackedEnum;
use Closure;
use DomainException;
use Filament\Notifications\Notification;

/**
 * Panel eylemlerinin `TicketService` çağrılarını çalıştıran ince sarmalayıcı.
 *
 * İş kuralları serviste kalır: geçersiz durum geçişi, kilitli talep, uygun olmayan atanan gibi reddedilen işlemler
 * (`DomainException`) kullanıcıya anlaşılır bir hata bildirimi olarak gösterilir; beklenmeyen hatalar yutulmaz.
 */
final class TicketOperation
{
    /**
     * İşlemi çalıştırır ve başarıyı bildirir.
     *
     * @param  Closure(): mixed  $operation
     * @return bool İşlem başarılıysa true
     */
    public static function run(Closure $operation, ?string $successTitle = null): bool
    {
        try {
            $operation();
        } catch (DomainException $exception) {
            Notification::make()->danger()->title(__('support_panel.notifications.failed'))->body($exception->getMessage())->send();

            return false;
        }

        if ($successTitle !== null) {
            Notification::make()->success()->title($successTitle)->send();
        }

        return true;
    }

    /** Seçim alanları enum sınıfıyla beslendiğinde durum enum örneği ya da düz değer olabilir; her ikisini de değere indirger. */
    public static function value(mixed $state): mixed
    {
        return $state instanceof BackedEnum ? $state->value : $state;
    }
}
