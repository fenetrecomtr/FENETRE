<?php

namespace App\Filament\Resources\Cms\Concerns;

use App\Site\Exceptions\InvalidSlugException;
use App\Site\Exceptions\PublishingException;
use App\Site\Exceptions\SlugConflictException;
use App\Site\Exceptions\StaleContentException;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Kayıt sırasında içerik katmanının beklenen iş hatalarını (eski sürüm çakışması, adres çakışması, geçersiz
 * adres/hiyerarşi, yayın engeli) kullanıcıya bildirim olarak gösterir ve kaydı güvenle durdurur. Yazma işlemi
 * tek veritabanı işleminde yürür; hata olursa hiçbir şey yarım kalmaz.
 */
trait GuardsContentErrors
{
    /**
     * @template T
     *
     * @param  Closure(): T  $write
     * @return T
     *
     * @throws Halt
     */
    protected function guardedWrite(Closure $write): mixed
    {
        try {
            return DB::transaction($write);
        } catch (StaleContentException|SlugConflictException|InvalidSlugException|InvalidArgumentException $exception) {
            $this->failWith($exception->getMessage());
        } catch (PublishingException $exception) {
            $this->failWith(implode("\n", $exception->reasons));
        }
    }

    /** Bu istekte kayıt reddedildi mi? Yaşam döngüsü eylemleri kayıt başarısızsa devam etmez. */
    protected bool $contentWriteFailed = false;

    /** @throws Halt */
    protected function failWith(string $message): never
    {
        $this->contentWriteFailed = true;

        Notification::make()
            ->danger()
            ->title(__('cms_panel.notifications.save_failed'))
            ->body($message)
            ->persistent()
            ->send();

        throw new Halt;
    }
}
