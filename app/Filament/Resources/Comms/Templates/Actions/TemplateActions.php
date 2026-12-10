<?php

namespace App\Filament\Resources\Comms\Templates\Actions;

use App\Enums\Comms\MessageChannel;
use App\Filament\Support\PanelUser;
use App\Models\Comms\CommsTemplate;
use App\Models\User;
use App\Services\Comms\Panel\TemplatePreviewer;
use App\Services\Comms\Panel\TemplateTestSender;
use App\Services\Comms\TemplateSynchronizer;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Şablon eylemleri (liste satırı ve düzenleme sayfası için ortak): önizleme, test gönderimi ve varsayılana sıfırlama.
 * Her eylem iki kez korunur: `authorize` ile arayüzde görünürlük ve eylem gövdesinde `Gate::authorize`;
 * test gönderimi ve sıfırlama ayrıca parola doğrulaması (sudo) ister.
 */
final class TemplateActions
{
    /** Önizleme: seçilen dilde, örnek verilerle gerçek çizim hattından geçmiş içerik (e-postada sandbox içinde HTML). */
    public static function preview(): Action
    {
        return Action::make('preview')
            ->label(__('comms_panel.templates.actions.preview'))
            ->icon(Heroicon::OutlinedEye)
            ->authorize('preview')
            ->modalHeading(__('comms_panel.templates.preview.heading'))
            ->modalWidth(Width::FiveExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('comms_panel.common.close'))
            ->schema(fn (CommsTemplate $record): array => [
                Select::make('locale')
                    ->label(__('comms_panel.templates.fields.locale'))
                    ->options(config('locales.supported'))
                    ->default(app()->getLocale())
                    ->live()
                    ->selectablePlaceholder(false),
                View::make('filament.comms.template-preview')
                    ->viewData(fn (Get $get): array => self::previewData($record, (string) ($get('locale') ?: app()->getLocale()))),
            ]);
    }

    /** Test gönderimi: kullanıcının kendi e-postasına (SMS'te girdiği telefona) örnek verili mesaj; günlükte "test" olarak görünür. */
    public static function testSend(): Action
    {
        return Action::make('testSend')
            ->label(__('comms_panel.templates.actions.test_send'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->authorize('sendTest')
            ->modalHeading(__('comms_panel.templates.test.heading'))
            ->modalDescription(fn (CommsTemplate $record): string => $record->channel === MessageChannel::Sms
                ? __('comms_panel.templates.test.description_sms')
                : __('comms_panel.templates.test.description_mail', ['email' => PanelUser::find()?->email]))
            ->schema(fn (CommsTemplate $record): array => [
                Select::make('locale')
                    ->label(__('comms_panel.templates.fields.locale'))
                    ->options(config('locales.supported'))
                    ->default(app()->getLocale())
                    ->required()
                    ->selectablePlaceholder(false),
                TextInput::make('phone')
                    ->label(__('comms_panel.templates.test.phone'))
                    ->tel()
                    ->placeholder(__('comms_panel.templates.test.phone_placeholder'))
                    ->maxLength(32)
                    ->required()
                    ->visible($record->channel === MessageChannel::Sms),
                ...SudoMode::fields(),
            ])
            ->action(function (CommsTemplate $record, array $data): void {
                Gate::authorize('sendTest', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                $user = PanelUser::find();

                if (! $user instanceof User) {
                    return;
                }

                try {
                    $message = app(TemplateTestSender::class)->send($record, $user, (string) $data['locale'], $data['phone'] ?? null);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title((string) collect($exception->errors())->flatten()->first())->send();

                    return;
                }

                $message === null
                    ? Notification::make()->warning()->title(__('comms_panel.templates.test.inactive'))->send()
                    : Notification::make()->success()->title(__('comms_panel.templates.test.sent'))->body(__('comms_panel.templates.test.sent_hint'))->send();
            });
    }

    /** Varsayılana sıfırlama: içerik dil dosyasındaki metne döner ve yeni sürüm olarak kaydedilir (geri alınabilir). */
    public static function reset(): Action
    {
        return Action::make('reset')
            ->label(__('comms_panel.templates.actions.reset'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->authorize('reset')
            ->visible(fn (CommsTemplate $record): bool => ! $record->isDefault())
            ->modalHeading(__('comms_panel.templates.reset.heading'))
            ->modalDescription(__('comms_panel.templates.reset.description'))
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (CommsTemplate $record, array $data, Component $livewire): void {
                Gate::authorize('reset', $record);
                abort_if($record->isDefault(), 403);

                if (! SudoMode::verify($data)) {
                    return;
                }

                app(TemplateSynchronizer::class)->reset($record, PanelUser::id());

                // Düzenleme sayfasındaki form sıfırlanan içeriği ve yeni sürüm numarasını göstersin diye sayfaya bildirilir.
                $livewire->dispatch('refreshForm');

                Notification::make()->success()->title(__('comms_panel.templates.reset.done'))->send();
            });
    }

    /**
     * Önizleme görünümünün verisi.
     *
     * @return array<string, mixed>
     */
    private static function previewData(CommsTemplate $template, string $locale): array
    {
        $locale = array_key_exists($locale, config('locales.supported')) ? $locale : (string) config('locales.default');
        $user = PanelUser::find();

        return [
            'rendered' => app(TemplatePreviewer::class)->render($template, $locale, $user instanceof User ? $user : null),
            'channel' => $template->channel,
            'active' => $template->is_active,
        ];
    }
}
