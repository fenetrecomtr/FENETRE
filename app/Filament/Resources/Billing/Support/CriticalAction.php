<?php

namespace App\Filament\Resources\Billing\Support;

use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Tax\TaxBlocked;
use App\Support\Security\SudoMode;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Kritik (parola doğrulamalı) ve iş kuralı hatası verebilen eylemler için ortak sarmalayıcı.
 * Sudo penceresi kapalıysa modala parola alanı eklenir; parola yanlışsa modal açık kalır. Servis iş kuralı hatası
 * (örn. vergi, kupon, kalan tutar) bildirim olarak gösterilir, beklenmeyen hatalar yutulmaz.
 */
final class CriticalAction
{
    /**
     * Eylem modalına eklenecek parola alanları (pencere açıksa boş).
     *
     * @return list<mixed>
     */
    public static function sudoFields(): array
    {
        return SudoMode::fields();
    }

    /**
     * Eylemin gövdesini parola doğrulaması ve hata bildirimiyle sarar.
     *
     * @template TModel of Model
     *
     * @param  Closure(array<string, mixed>, TModel): mixed  $handler
     * @param  list<class-string<Throwable>>  $expected  Bildirim olarak gösterilecek iş kuralı hataları
     */
    public static function wrap(Action $action, Closure $handler, bool $sudo = true, array $expected = []): Action
    {
        return $action->action(function (array $data, mixed $record, Action $self) use ($handler, $sudo, $expected): void {
            if ($sudo && ! SudoMode::verify($data)) {
                $self->halt();

                return;
            }

            try {
                $handler($data, $record);
            } catch (Throwable $exception) {
                if (! self::isExpected($exception, $expected)) {
                    throw $exception;
                }

                Notification::make()->danger()->title(__('billing_panel.common.action_failed'))->body(self::describe($exception))->send();
                $self->halt();
            }
        });
    }

    /** Vergi ve kupon nedenleri çevrilmiş enum etiketiyle, diğer iş kuralı hataları servis iletisiyle gösterilir. */
    private static function describe(Throwable $exception): string
    {
        return match (true) {
            $exception instanceof TaxBlocked => $exception->reason->getLabel(),
            $exception instanceof CouponRejected => $exception->reason->getLabel(),
            default => $exception->getMessage(),
        };
    }

    /** @param  list<class-string<Throwable>>  $expected */
    private static function isExpected(Throwable $exception, array $expected): bool
    {
        foreach ($expected as $class) {
            if ($exception instanceof $class) {
                return true;
            }
        }

        return false;
    }
}
