<?php

namespace App\Filament\Pages\Comms;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Concerns\ConfirmsSudo;
use App\Auth\Permission;
use App\Rules\PublicMailHost;
use App\Services\Comms\Dns\DnsCheckItem;
use App\Services\Comms\Dns\MailDnsChecker;
use App\Settings\CommsSettings;
use App\Support\Comms\RuntimeCommsConfig;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * İletişim Ayarları: gönderen kimliği, yedekli SMTP (birincil -> yedek), SMS sağlayıcıları (NetGSM, Twilio), gelen kutusu (IMAP) ve DNS sağlık kartı.
 *
 * Sırlar (SMTP/IMAP/NetGSM parolaları) şifreli saklanır, forma ASLA geri doldurulmaz ("boş = değişmez") ve günlüğe girmez.
 * Yetkiler bölüm bazlıdır: e-posta alanları `settings_mail.*`, SMS alanları `settings_sms.*`; bir parolayı değiştirmek ayrıca
 * `manage_secrets` izni ve parola doğrulaması (sudo) ister. İzni olmayan bölümün alanları salt okunurdur ve kayıtta atılır.
 */
class ManageCommsSettings extends SettingsPage
{
    use AuthorizesByPermission, ConfirmsSudo;

    protected static string $settings = CommsSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 70;

    protected static ?string $slug = 'comms/settings';

    /** Parola taşıyan e-posta ayar grupları (yetki: `settings_mail.*`). */
    private const MAIL_GROUPS = ['mail_primary', 'mail_secondary', 'imap'];

    /** Parola taşıyan SMS ayar grupları (yetki: `settings_sms.*`). */
    private const SMS_GROUPS = ['netgsm', 'twilio'];

    /**
     * Parolanın GİDECEĞİ yeri belirleyen alanlar. Bunlar değişirse kayıtlı parola yeni hedefe taşınmaz:
     * değişiklik `manage_secrets` + parola doğrulaması (sudo) ister ve parola yeniden girilmedikçe silinir.
     */
    private const DESTINATION_FIELDS = ['host', 'port', 'username', 'encryption', 'usercode', 'account_sid'];

    /**
     * Son DNS denetiminin sonucu (denetim yapılmadıysa null). Düz diziler: Livewire durumuna güvenle yazılır.
     *
     * @var list<array{check: string, status: string, host: string, message: string}>|null
     */
    public ?array $dnsResults = null;

    protected static function requiredPermission(): Permission
    {
        return Permission::SettingsMailView;
    }

    /** E-posta veya SMS bölümünü görebilen herkes sayfayı açar; bölüm alanları ayrıca izne bağlıdır. */
    public static function canAccess(): bool
    {
        return Gate::allows(Permission::SettingsMailView->value) || Gate::allows(Permission::SettingsSmsView->value);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getNavigationLabel(): string
    {
        return __('comms_panel.settings.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('comms_panel.settings.title');
    }

    #[Unexposed]
    public function canEdit(): bool
    {
        return $this->canManageMail() || $this->canManageSms();
    }

    /** Kaydetme yetkisiz çağrıda sessizce yok sayılmaz: doğrudan Livewire çağrısı 403 verir. */
    #[Exposed]
    public function save(): void
    {
        abort_unless($this->canEdit(), 403);

        parent::save();
    }

    public function form(Schema $schema): Schema
    {
        $mail = fn (): bool => ! $this->canManageMail();
        $sms = fn (): bool => ! $this->canManageSms();

        return $schema->components([
            Section::make(__('comms_panel.settings.sections.sender'))->icon(Heroicon::OutlinedAtSymbol)->columns(2)->disabled($mail)->schema([
                TextInput::make('from_address')->label(__('comms_panel.settings.fields.from_address'))->email()->maxLength(255),
                TextInput::make('from_name')->label(__('comms_panel.settings.fields.from_name'))->maxLength(120),
                TextInput::make('reply_to')->label(__('comms_panel.settings.fields.reply_to'))->email()->maxLength(255),
            ]),
            $this->smtpSection('mail_primary', __('comms_panel.settings.sections.primary'), $mail),
            $this->smtpSection('mail_secondary', __('comms_panel.settings.sections.secondary'), $mail),
            Section::make(__('comms_panel.settings.sections.imap'))->icon(Heroicon::OutlinedInboxArrowDown)->columns(2)->collapsed()->disabled($mail)->schema([
                TextInput::make('imap.host')->label(__('comms_panel.settings.fields.host'))->maxLength(255)->rule('regex:/^[A-Za-z0-9.\-]+$/')->rule(new PublicMailHost),
                TextInput::make('imap.port')->label(__('comms_panel.settings.fields.port'))->numeric()->minValue(1)->maxValue(65535)->integer(),
                Select::make('imap.encryption')->label(__('comms_panel.settings.fields.encryption'))->options(self::options(CommsSettings::IMAP_ENCRYPTIONS, 'comms_panel.settings.imap_encryptions'))->selectablePlaceholder(false),
                TextInput::make('imap.folder')->label(__('comms_panel.settings.fields.folder'))->maxLength(120),
                TextInput::make('imap.username')->label(__('comms_panel.settings.fields.username'))->maxLength(255)->autocomplete(false),
                $this->secretInput('imap.password', 'imap', true),
            ]),
            Section::make(__('comms_panel.settings.sections.sms'))->icon(Heroicon::OutlinedDevicePhoneMobile)->columns(2)->disabled($sms)->schema([
                Select::make('sms_driver')->label(__('comms_panel.settings.fields.sms_driver'))
                    ->options(self::options(CommsSettings::SMS_DRIVERS, 'comms_panel.settings.sms_drivers'))
                    ->helperText(__('comms_panel.settings.sms_driver_hint'))
                    ->selectablePlaceholder(false)
                    ->required(),
                TextInput::make('netgsm.header')->label(__('comms_panel.settings.fields.netgsm_header'))->maxLength(30),
                TextInput::make('netgsm.usercode')->label(__('comms_panel.settings.fields.netgsm_usercode'))->maxLength(60)->autocomplete(false),
                $this->secretInput('netgsm.password', 'netgsm', false),
                TextInput::make('twilio.account_sid')->label(__('comms_panel.settings.fields.twilio_account_sid'))->maxLength(60)->autocomplete(false),
                TextInput::make('twilio.from')->label(__('comms_panel.settings.fields.twilio_from'))->helperText(__('comms_panel.settings.fields.twilio_from_hint'))->maxLength(60),
                $this->secretInput('twilio.password', 'twilio', false, __('comms_panel.settings.fields.twilio_token')),
            ]),
            Section::make(__('comms_panel.settings.sections.dns'))->icon(Heroicon::OutlinedShieldCheck)->description(__('comms_panel.settings.dns.hint'))->schema([
                View::make('filament.comms.dns-health')->viewData(fn (): array => ['results' => $this->dnsResults]),
            ]),
        ]);
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkDns')
                ->label(__('comms_panel.settings.dns.check'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => Gate::allows(Permission::SettingsMailView->value))
                ->action(fn () => $this->checkDns()),
        ];
    }

    /** DNS denetimini çalıştırır (yalnız istendiğinde: DNS sorguları sayfa açılışını yavaşlatmasın). */
    public function checkDns(): void
    {
        abort_unless(Gate::allows(Permission::SettingsMailView->value), 403);

        app(RuntimeCommsConfig::class)->ensureApplied();

        $this->dnsResults = array_map(fn (DnsCheckItem $item): array => [
            'check' => $item->check,
            'status' => $item->status,
            'host' => $item->host,
            'message' => $item->message(),
        ], app(MailDnsChecker::class)->check());
    }

    /**
     * Forma yalnız sır olmayan değerler gider: parola alanları boş doldurulur ("boş = değişmez").
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach ([...self::MAIL_GROUPS, ...self::SMS_GROUPS] as $group) {
            $data[$group]['password'] = null;
        }

        return $data;
    }

    /**
     * Kayıt öncesi: izinsiz bölümler ve yetkisiz sır değişiklikleri atılır, boş parola eskisini korur,
     * yeni parola için parola doğrulaması (sudo) istenir.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws Halt
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(CommsSettings::class);
        $result = [];
        $secretChanged = false;
        $deniedRedirect = false;

        foreach (['from_address', 'from_name', 'reply_to'] as $field) {
            $result[$field] = $this->canManageMail() ? ($data[$field] ?? null) : $current->{$field};
        }

        $result['sms_driver'] = $this->canManageSms() ? ($data['sms_driver'] ?? $current->sms_driver) : $current->sms_driver;

        foreach ([...self::MAIL_GROUPS, ...self::SMS_GROUPS] as $group) {
            $isMail = in_array($group, self::MAIL_GROUPS, true);
            $existing = $current->{$group};

            if (! ($isMail ? $this->canManageMail() : $this->canManageSms())) {
                $result[$group] = $existing;

                continue;
            }

            $submitted = array_replace($existing, (array) ($data[$group] ?? []));
            $newPassword = $submitted['password'] ?? null;
            $canManageSecrets = $isMail ? $this->canManageMailSecrets() : $this->canManageSmsSecrets();
            $redirected = $this->destinationChanged($existing, $submitted);

            // Parolanın hedefini değiştirmek sır yönetimi yetkisi ister; yetkisiz değişiklik kayıtta atılır.
            if ($redirected && ! $canManageSecrets) {
                $submitted = $this->restoreDestination($existing, $submitted);
                $redirected = false;
                $deniedRedirect = true;
            }

            if (filled($newPassword) && $canManageSecrets) {
                $secretChanged = true;
            } else {
                // Hedef değiştiyse eski parola yeni sunucuya gitmez: yeniden girilmesi zorunludur.
                $submitted['password'] = $redirected ? null : ($existing['password'] ?? null);
            }

            $secretChanged = $secretChanged || $redirected;
            $result[$group] = $submitted;
        }

        if ($deniedRedirect) {
            Notification::make()->warning()->title(__('comms_security.destination_denied'))->send();
        }

        if ($secretChanged && ! $this->ensureSudo('save')) {
            throw new Halt;
        }

        return $result;
    }

    /**
     * Bağlantı hedefi (sunucu, port, kullanıcı, şifreleme) değişti mi? Boş/yeni ve etkinleştirme geçişi sayılmaz:
     * ilk kurulumda (kayıtlı hedef yok) kaydedilecek bir parola da yoktur.
     *
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $submitted
     */
    private function destinationChanged(array $existing, array $submitted): bool
    {
        foreach (self::DESTINATION_FIELDS as $field) {
            if (! array_key_exists($field, $submitted)) {
                continue;
            }

            if ((string) ($existing[$field] ?? '') !== (string) ($submitted[$field] ?? '')) {
                return filled($existing['password'] ?? null) || filled($submitted['password'] ?? null);
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $submitted
     * @return array<string, mixed>
     */
    private function restoreDestination(array $existing, array $submitted): array
    {
        foreach (self::DESTINATION_FIELDS as $field) {
            if (array_key_exists($field, $existing)) {
                $submitted[$field] = $existing[$field];
            }
        }

        return $submitted;
    }

    /** Kayıttan sonra yeni değerler bir sonraki gönderimden itibaren geçerli olur. */
    protected function afterSave(): void
    {
        app(RuntimeCommsConfig::class)->refresh();

        // Yazılan parola ekranda ve Livewire durumunda kalmaz.
        foreach ([...self::MAIL_GROUPS, ...self::SMS_GROUPS] as $group) {
            $this->data[$group]['password'] = null;
        }
    }

    /** SMTP profili bölümü (birincil ve yedek aynı alanları taşır). */
    private function smtpSection(string $prefix, string $heading, Closure $disabled): Section
    {
        return Section::make($heading)->icon(Heroicon::OutlinedServerStack)->columns(2)->collapsed($prefix === 'mail_secondary')->disabled($disabled)->schema([
            Toggle::make("{$prefix}.enabled")->label(__('comms_panel.settings.fields.enabled'))->live()->columnSpanFull(),
            TextInput::make("{$prefix}.host")->label(__('comms_panel.settings.fields.host'))
                ->maxLength(255)
                ->rule('regex:/^[A-Za-z0-9.\-]+$/')
                ->rule(new PublicMailHost)
                ->required(fn (Get $get): bool => (bool) $get("{$prefix}.enabled")),
            TextInput::make("{$prefix}.port")->label(__('comms_panel.settings.fields.port'))->numeric()->integer()->minValue(1)->maxValue(65535)
                ->required(fn (Get $get): bool => (bool) $get("{$prefix}.enabled")),
            Select::make("{$prefix}.encryption")->label(__('comms_panel.settings.fields.encryption'))->options(self::options(CommsSettings::ENCRYPTIONS, 'comms_panel.settings.encryptions'))->selectablePlaceholder(false),
            TextInput::make("{$prefix}.timeout")->label(__('comms_panel.settings.fields.timeout'))->numeric()->integer()->minValue(1)->maxValue(60)->suffix(__('comms_panel.settings.units.seconds')),
            TextInput::make("{$prefix}.username")->label(__('comms_panel.settings.fields.username'))->maxLength(255)->autocomplete(false),
            $this->secretInput("{$prefix}.password", $prefix, true),
        ]);
    }

    /** Parola alanı: değer geri doldurulmaz, göster düğmesi yok; kayıtlı bir değer varsa ipucu gösterir. */
    private function secretInput(string $path, string $group, bool $mail, ?string $label = null): TextInput
    {
        return TextInput::make($path)
            ->label($label ?? __('comms_panel.settings.fields.password'))
            ->password()
            ->revealable(false)
            ->autocomplete('new-password')
            ->maxLength(255)
            ->disabled(fn (): bool => ! ($mail ? $this->canManageMailSecrets() : $this->canManageSmsSecrets()))
            ->placeholder(fn (): ?string => filled(app(CommsSettings::class)->{$group}['password'] ?? null) ? str_repeat('•', 8) : null)
            ->helperText(__('comms_panel.settings.secret_hint'));
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private static function options(array $values, ?string $langPrefix = null): array
    {
        return collect($values)->mapWithKeys(fn (string $value): array => [$value => $langPrefix !== null ? __($langPrefix.'.'.$value) : strtoupper($value)])->all();
    }

    private function canManageMail(): bool
    {
        return Gate::allows(Permission::SettingsMailManage->value);
    }

    private function canManageMailSecrets(): bool
    {
        return Gate::allows(Permission::SettingsMailManageSecrets->value);
    }

    private function canManageSms(): bool
    {
        return Gate::allows(Permission::SettingsSmsManage->value);
    }

    private function canManageSmsSecrets(): bool
    {
        return Gate::allows(Permission::SettingsSmsManageSecrets->value);
    }
}
