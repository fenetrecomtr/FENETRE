<?php

namespace App\Filament\Resources\Comms\Messages\Actions;

use App\Auth\Permission;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\SuppressionReason;
use App\Filament\Support\PanelUser;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Comms\Panel\MessageResender;
use App\Services\Comms\SuppressionService;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Gönderim günlüğü eylemleri (liste satırı ve ayrıntı sayfası için ortak). Her eylem iki kez korunur:
 * arayüzde `visible` (izin + kayıt durumu) ve gövdede `Gate::authorize` + durum denetimi; çünkü Sahip'in
 * genel yetki geçişi durum kurallarını (yalnız başarısız/sekmiş mesaj yeniden gönderilir) atlayamaz.
 * Yeniden gönderme ve alıcıyı gösterme parola doğrulaması (sudo) ister.
 */
final class MessageActions
{
    /** Başarısız ya da sekmiş mesajı aynı içerikle yeni bir günlük kaydı olarak yeniden gönderir. */
    public static function resend(): Action
    {
        return Action::make('resend')
            ->label(__('comms_panel.messages.actions.resend'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (OutboundMessage $record): bool => self::canResend($record))
            ->modalHeading(__('comms_panel.messages.resend.heading'))
            ->modalDescription(__('comms_panel.messages.resend.description'))
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (OutboundMessage $record, array $data): void {
                abort_unless(self::canResend($record), 403);

                if (! SudoMode::verify($data)) {
                    return;
                }

                $actor = PanelUser::find();

                try {
                    app(MessageResender::class)->resend($record, $actor instanceof User ? $actor : abort(403));
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title((string) collect($exception->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title(__('comms_panel.messages.resend.done'))->send();
            });
    }

    /** Tam alıcı adresini bir kez gösterir; her gösterim etkinlik günlüğüne yazılır. */
    public static function revealRecipient(): Action
    {
        return Action::make('revealRecipient')
            ->label(__('comms_panel.messages.actions.reveal'))
            ->icon(Heroicon::OutlinedEye)
            ->visible(fn (OutboundMessage $record): bool => Gate::allows('revealRecipient', $record))
            ->modalHeading(__('comms_panel.messages.reveal.heading'))
            ->modalDescription(__('comms_panel.messages.reveal.description'))
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (OutboundMessage $record, array $data): void {
                Gate::authorize('revealRecipient', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                activity('comms')->performedOn($record)->event('recipient_revealed')->log('recipient_revealed');

                Notification::make()->info()->title(__('comms_panel.messages.reveal.title'))->body($record->recipient_encrypted)->persistent()->send();
            });
    }

    /** Alıcı adresini bastırma listesine elle ekler (kaynak mesaj olarak bu kayıt bağlanır). */
    public static function suppress(): Action
    {
        return Action::make('suppress')
            ->label(__('comms_panel.messages.actions.suppress'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (): bool => Gate::allows(Permission::MessageSuppressionsManage->value))
            ->modalHeading(__('comms_panel.messages.suppress.heading'))
            ->modalDescription(__('comms_panel.messages.suppress.description'))
            ->schema([
                Textarea::make('note')->label(__('comms_panel.suppressions.fields.note'))->rows(2)->maxLength(500),
            ])
            ->action(function (OutboundMessage $record, array $data): void {
                Gate::authorize(Permission::MessageSuppressionsManage->value);

                app(SuppressionService::class)->suppress($record->channel, $record->recipient_encrypted, SuppressionReason::Manual, $record->getKey(), $data['note'] ?? null, PanelUser::id());

                Notification::make()->success()->title(__('comms_panel.messages.suppress.done'))->send();
            });
    }

    /** İzin + durum: yalnız başarısız/sekmiş mesaj ve yetkili kullanıcı. */
    private static function canResend(OutboundMessage $record): bool
    {
        $user = PanelUser::find();

        return $user instanceof User
            && $user->hasPermission(Permission::MessageLogResend)
            && Gate::forUser($user)->allows('resend', $record)
            && in_array($record->status, [MessageStatus::Failed, MessageStatus::Bounced], true);
    }
}
