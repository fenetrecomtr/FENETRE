<?php

namespace App\Filament\Pages\Api;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Services\Api\ApiOptions;
use App\Settings\ApiSettings;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Geliştirici: API işletme ayarları (açık/kapalı, jeton ömrü, IP izin listesi zorunluluğu, istek sınırı, webhook).
 * Her alan bir geçersiz kılmadır: boş = ortam (`config/api.php`) değeri geçerli. Anahtar/SSRF gibi güvenlik değerleri
 * bilerek panelde yoktur. Tüm jetonları iptal edebilen (yönetici) izni gerekir; sayfayı görmek ve kaydetmek aynı izne bağlıdır.
 */
class ManageApiSettings extends SettingsPage
{
    use AuthorizesByPermission;

    protected static string $settings = ApiSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'developer/api-settings';

    /** Boolean alanlar: forma Select olarak ('' = ortam, '1' = açık, '0' = kapalı) bağlanır. */
    private const BOOLEANS = ['enabled', 'require_ip_allowlist', 'webhooks_enabled'];

    protected static function requiredPermission(): Permission
    {
        return Permission::ApiTokensRevokeAll;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.developer');
    }

    public static function getNavigationLabel(): string
    {
        return __('api.settings.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('api.settings.title');
    }

    #[Exposed]
    public function save(): void
    {
        abort_unless(Gate::allows(Permission::ApiTokensRevokeAll->value), 403);

        parent::save();
    }

    public function form(Schema $schema): Schema
    {
        $choice = fn (string $name): Select => Select::make($name)
            ->label(__('api.settings.fields.'.$name))
            ->options(['' => __('api.settings.environment_default'), '1' => __('api.settings.on'), '0' => __('api.settings.off')])
            ->selectablePlaceholder(false);

        $number = fn (string $name, int $min, int $max): TextInput => TextInput::make($name)
            ->label(__('api.settings.fields.'.$name))
            ->numeric()->integer()->minValue($min)->maxValue($max)
            ->placeholder(__('api.settings.environment_default'));

        return $schema->components([
            Section::make(__('api.settings.sections.access'))->description(__('api.settings.intro'))->schema([
                $choice('enabled'),
                $choice('require_ip_allowlist'),
                $number('token_default_days', 1, 3650),
                $number('token_max_days', 1, 3650)->rules([$this->maxDaysNotBelowDefault(...)]),
                $number('rate_limit_per_minute', 1, 100000),
            ])->columns(2),
            Section::make(__('api.settings.sections.webhooks'))->schema([
                $choice('webhooks_enabled'),
                $number('webhooks_max_endpoints', 1, 1000),
            ])->columns(2),
        ]);
    }

    /**
     * Azami jeton süresi, varsayılan süreden küçük olamaz. Varsayılan süre boşsa (ortam değeri geçerli) karşılaştırılacak
     * bir alan değeri yoktur; kural yalnız iki alan da doluyken uygulanır. Etkin değerlerin tutarlılığını `ApiOptions` sağlar.
     */
    private function maxDaysNotBelowDefault(Get $get): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get): void {
            $default = $get('token_default_days');

            if (filled($value) && filled($default) && (int) $value < (int) $default) {
                $fail(__('validation.gte.numeric', ['attribute' => __('api.settings.fields.token_max_days'), 'value' => $default]));
            }
        };
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (self::BOOLEANS as $key) {
            $data[$key] = $data[$key] === null ? '' : ($data[$key] ? '1' : '0');
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (self::BOOLEANS as $key) {
            $data[$key] = ($data[$key] ?? '') === '' ? null : $data[$key] === '1';
        }

        foreach (['token_default_days', 'token_max_days', 'rate_limit_per_minute', 'webhooks_max_endpoints'] as $key) {
            $data[$key] = filled($data[$key] ?? null) ? (int) $data[$key] : null;
        }

        return $data;
    }

    /** Kayıttan sonra anlık görüntü silinir; sonraki istek yeni değerleri okur. */
    protected function afterSave(): void
    {
        Cache::forget(ApiOptions::SNAPSHOT_KEY);
    }
}
