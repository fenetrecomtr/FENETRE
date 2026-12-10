<?php

namespace App\Filament\Resources\Support\Mailboxes\Schemas;

use App\Enums\Support\MailboxDriver;
use App\Models\Support\SupportMailbox;
use App\Models\Support\SupportQueue;
use App\Rules\PublicMailHost;
use App\Support\Security\SudoMode;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Lang;

/**
 * Posta kutusu formu. Gizli değerler (webhook anahtarı, IMAP parolası) forma geri yazılmaz: boş bırakılan
 * parola alanı mevcut değeri korur. Webhook anahtarı sunucuda üretilir ve yalnız oluşturulurken bir kez gösterilir.
 */
class SupportMailboxForm
{
    /** @var list<string> Gelen webhook sağlayıcıları (doğrulama kalıpları `InboundWebhookVerifier`'dadır). */
    public const PROVIDERS = ['postmark', 'mailgun', 'generic'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('support_panel.sections.general'))->columns(2)->schema([
                TextInput::make('name')->label(__('support_panel.fields.name'))->required()->maxLength(120),
                TextInput::make('address')->label(__('support_panel.mailboxes.address'))->email()->required()->maxLength(190)->unique(ignoreRecord: true),
                Select::make('queue_id')
                    ->label(__('support_panel.fields.queue'))
                    ->options(fn (): array => SupportQueue::query()->where('is_active', true)->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                    ->required(),
                Toggle::make('is_active')->label(__('support_panel.fields.active'))->default(true),
                Select::make('driver')
                    ->label(__('support_panel.mailboxes.driver'))
                    ->options(fn (): array => collect(MailboxDriver::cases())
                        ->filter(fn (MailboxDriver $driver): bool => $driver !== MailboxDriver::Imap || config('support.inbound.imap_enabled'))
                        ->mapWithKeys(fn (MailboxDriver $driver): array => [$driver->value => $driver->getLabel()])
                        ->all())
                    ->default(MailboxDriver::Webhook->value)
                    ->live()
                    ->required(),
            ]),
            Section::make(__('support_panel.mailboxes.webhook'))
                ->visible(fn (Get $get): bool => $get('driver') === MailboxDriver::Webhook->value)
                ->columns(2)
                ->schema([
                    Select::make('provider')
                        ->label(__('support_panel.mailboxes.provider'))
                        ->options(array_combine(self::PROVIDERS, array_map(fn (string $provider): string => __("support_panel.mailboxes.providers.{$provider}"), self::PROVIDERS)))
                        ->required(fn (Get $get): bool => $get('driver') === MailboxDriver::Webhook->value),
                    TextInput::make('webhook_url')
                        ->label(__('support_panel.mailboxes.webhook_url'))
                        ->disabled()
                        ->dehydrated(false)
                        ->copyable()
                        ->formatStateUsing(fn (?SupportMailbox $record): ?string => $record !== null ? route('support.inbound', ['mailbox' => $record->public_id]) : null)
                        ->visible(fn (?SupportMailbox $record): bool => $record !== null)
                        ->helperText(__('support_panel.mailboxes.webhook_help')),
                ]),
            Section::make(__('support_panel.mailboxes.imap'))
                ->visible(fn (Get $get): bool => $get('driver') === MailboxDriver::Imap->value)
                ->columns(2)
                ->schema([
                    TextInput::make('host')->label(__('support_panel.mailboxes.host'))->maxLength(255)->rule('regex:/^[A-Za-z0-9.\-]+$/')->rule(new PublicMailHost)->required(fn (Get $get): bool => $get('driver') === MailboxDriver::Imap->value),
                    TextInput::make('port')->label(__('support_panel.mailboxes.port'))->numeric()->integer()->minValue(1)->maxValue(65535)->default(993),
                    Select::make('encryption')->label(__('support_panel.mailboxes.encryption'))->options(['ssl' => 'SSL', 'tls' => 'TLS', 'none' => __('support_panel.mailboxes.no_encryption')])->default('ssl'),
                    TextInput::make('folder')->label(__('support_panel.mailboxes.folder'))->maxLength(120)->default('INBOX'),
                    TextInput::make('username')->label(__('support_panel.mailboxes.username'))->maxLength(255)->autocomplete(false),
                    TextInput::make('password')
                        ->label(__('support_panel.mailboxes.password'))
                        ->password()
                        ->revealable()
                        ->autocomplete('new-password')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText(fn (?SupportMailbox $record): ?string => $record !== null ? Lang::string('support_panel.mailboxes.password_keep') : null),
                ]),
            Section::make(__('support_panel.mailboxes.security'))->schema(SudoMode::fields())->visible(fn (): bool => ! SudoMode::isActive()),
        ]);
    }
}
