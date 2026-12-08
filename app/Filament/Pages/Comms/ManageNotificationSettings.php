<?php

namespace App\Filament\Pages\Comms;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Settings\NotificationSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Bildirim Ayarları: günlük özet (digest) e-postasının sistem genelinde açılması ve gönderim saati.
 * Özeti kullanıcılar kendi "Bildirim Tercihlerim" sayfasından seçer; burası yalnız ana anahtardır.
 * Yetki e-posta ayarlarıyla aynıdır (`settings_mail.*`).
 */
class ManageNotificationSettings extends SettingsPage
{
    use AuthorizesByPermission;

    protected static string $settings = NotificationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 75;

    protected static ?string $slug = 'comms/notification-settings';

    protected static function requiredPermission(): Permission
    {
        return Permission::SettingsMailView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getNavigationLabel(): string
    {
        return __('comms_panel.notification_settings.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('comms_panel.notification_settings.title');
    }

    /** Kaydetme yetkisiz çağrıda sessizce yok sayılmaz: doğrudan Livewire çağrısı 403 verir. */
    #[Exposed]
    public function save(): void
    {
        abort_unless(Gate::allows(Permission::SettingsMailManage->value), 403);

        parent::save();
    }

    public function form(Schema $schema): Schema
    {
        $editable = Gate::allows(Permission::SettingsMailManage->value);

        return $schema->components([
            Section::make(__('comms_panel.notification_settings.digest_section'))
                ->description(__('comms_panel.notification_settings.digest_intro'))
                ->disabled(! $editable)
                ->schema([
                    Toggle::make('digest_enabled')->label(__('comms_panel.notification_settings.digest_enabled')),
                    TextInput::make('digest_send_at')
                        ->label(__('comms_panel.notification_settings.digest_send_at'))
                        ->helperText(__('comms_panel.notification_settings.digest_send_at_hint'))
                        ->required()
                        ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')
                        ->placeholder('08:00')
                        ->maxLength(5),
                ]),
        ]);
    }
}
