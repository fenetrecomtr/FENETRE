<?php

namespace App\Filament\Pages\Comms;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationEvent;
use App\Models\User;
use App\Services\Comms\Digest\DigestPreference;
use App\Services\Comms\Panel\UserPreferenceMatrix;
use App\Settings\NotificationSettings;
use BackedEnum;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Lang;
use UnitEnum;

/**
 * Bildirim Tercihlerim: oturumdaki kullanıcının olay x kanal (panel içi, e-posta) seçimleri. Her kullanıcı yalnız KENDİ
 * tercihlerini görür ve kaydeder (kullanıcı kimliği oturumdan gelir, istemciden alınmaz). Kilitli hücreler ve kritik
 * olaylar değişmez; kayıt `comms_user_preferences` tablosuna yazılır ve `PreferenceEvaluator` gönderimde uygular.
 *
 * @property-read Schema $form
 */
class NotificationPreferences extends Page
{
    use AuthorizesByPermission;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsVertical;

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'comms/notification-preferences';

    protected string $view = 'filament.comms.notification-preferences';

    protected static function requiredPermission(): Permission
    {
        return Permission::NotificationCenterView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getNavigationLabel(): string
    {
        return __('comms_panel.preferences.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('comms_panel.preferences.title');
    }

    public function mount(): void
    {
        $this->form->fill(['matrix' => $this->currentState(), 'digest' => app(DigestPreference::class)->isOptedIn($this->user())]);
    }

    public function form(Schema $schema): Schema
    {
        $rows = collect($this->rows())->groupBy(fn (array $row): string => $row['event']->spec()->category->value);
        $sections = [];

        if (app(NotificationSettings::class)->digest_enabled) {
            $sections[] = Section::make(__('comms_panel.preferences.digest'))
                ->schema([Toggle::make('digest')->label(__('comms_panel.preferences.digest'))->helperText(__('comms_panel.preferences.digest_hint'))]);
        }

        foreach (NotificationCategory::cases() as $category) {
            if (! $rows->has($category->value)) {
                continue;
            }

            $sections[] = Section::make($category->label())
                ->collapsible()
                ->schema($rows[$category->value]->map(fn (array $row): Fieldset => $this->eventFieldset($row))->all());
        }

        return $schema->components($sections)->statePath('data');
    }

    /** Seçimleri yalnız oturumdaki kullanıcı için kaydeder. */
    public function save(): void
    {
        $user = $this->user();
        $state = (array) ($this->form->getState()['matrix'] ?? []);

        app(UserPreferenceMatrix::class)->save($user, $this->toEventKeys($state));

        if (app(NotificationSettings::class)->digest_enabled) {
            app(DigestPreference::class)->set($user, (bool) ($this->form->getState()['digest'] ?? false));
        }

        $this->form->fill(['matrix' => $this->currentState(), 'digest' => app(DigestPreference::class)->isOptedIn($user)]);

        Notification::make()->success()->title(__('comms_panel.preferences.saved'))->send();
    }

    /**
     * Bir olayın kanal anahtarlı geçiş düğmeleri.
     *
     * @param  array{event: NotificationEvent, cells: array<string, array{enabled: bool, locked: bool}>}  $row
     */
    private function eventFieldset(array $row): Fieldset
    {
        $key = UserPreferenceMatrix::stateKey($row['event']);
        $toggles = [];

        foreach ($row['cells'] as $channel => $cell) {
            $toggles[] = Toggle::make("matrix.{$key}.{$channel}")
                ->label(__('comms.channels.'.$channel))
                ->disabled($cell['locked'])
                ->helperText($cell['locked'] ? Lang::string('comms_panel.preferences.locked') : null);
        }

        return Fieldset::make($row['event']->label())->columns(2)->schema($toggles);
    }

    /**
     * @return list<array{event: NotificationEvent, cells: array<string, array{enabled: bool, locked: bool}>}>
     */
    private function rows(): array
    {
        return app(UserPreferenceMatrix::class)->for($this->user());
    }

    /** @return array<string, array<string, bool>> Güvenli olay anahtarı => kanal => açık mı */
    private function currentState(): array
    {
        $state = [];

        foreach ($this->rows() as $row) {
            $state[UserPreferenceMatrix::stateKey($row['event'])] = array_map(fn (array $cell): bool => $cell['enabled'], $row['cells']);
        }

        return $state;
    }

    /**
     * Form anahtarlarını (`license__expiring`) olay anahtarına (`license.expiring`) çevirir.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, array<string, bool>>
     */
    private function toEventKeys(array $state): array
    {
        $events = [];

        foreach ($state as $key => $channels) {
            if (is_array($channels)) {
                $events[str_replace('__', '.', (string) $key)] = array_map(fn (mixed $value): bool => (bool) $value, $channels);
            }
        }

        return $events;
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
