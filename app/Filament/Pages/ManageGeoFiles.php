<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Concerns\ConfirmsSudo;
use App\Auth\Permission;
use App\Models\SeoTextFile;
use App\Models\SeoTextFileVersion;
use App\Settings\SeoSettings;
use App\Support\Security\SudoMode;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Enums\TextFileMode;
use App\Support\Seo\Geo\TextFileRenderer;
use App\Support\Seo\Geo\Validation\AdsTxtValidator;
use App\Support\Seo\Geo\Validation\LlmsValidator;
use App\Support\Seo\Geo\Validation\RobotsValidator;
use App\Support\Seo\Geo\Validation\SecurityTxtValidator;
use App\Support\Seo\Geo\Validation\TextFilePathRule;
use App\Support\Seo\Geo\Validation\TextFileValidation;
use App\Support\Seo\SiteIdentity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use UnitEnum;

/**
 * GEO ve arama motoru metin dosyaları: robots.txt, llms.txt, llms-full.txt, humans.txt, security.txt, ads.txt
 * ve özel .txt dosyaları. Sunucuya bağlanmadan düzenlenir; her kayıt yeni sürüm üretir, geri yüklenebilir.
 *
 * @property-read Schema $form
 */
class ManageGeoFiles extends Page
{
    use AuthorizesByPermission, ConfirmsSudo;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 94;

    protected static ?string $slug = 'geo-files';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /**
     * Düzenlenen dosyanın kimliği. İstemci tarafından yazılamaz (`#[Locked]`); yalnızca sunucu tarafında
     * dosya seçimi ve kayıt akışları değiştirir. `data.file_id` yalnızca seçim kutusunun gösterimidir.
     */
    #[Locked]
    public ?int $fileId = null;

    /**
     * Aynı istekte yinelenen üretimi önlemek için son doğrulama sonucu: [girdi özeti, sonuç].
     *
     * @var array{string, TextFileValidation}|null
     */
    private ?array $validationMemo = null;

    /**
     * Aynı istekte seçili dosyayı tekrar sorgulamamak için bellek kopyası: [dosya kimliği, kayıt]. Her istekte sıfırlanır.
     *
     * @var array{int, SeoTextFile|null}|null
     */
    private ?array $fileMemo = null;

    protected static function requiredPermission(): Permission
    {
        return Permission::GeoFilesView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('seo.files.title');
    }

    public function getTitle(): string
    {
        return __('seo.files.title');
    }

    public function mount(): void
    {
        $this->form->fill($this->stateFor(SeoTextFile::query()->where('path', 'robots.txt')->firstOrFail()));
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make(__('seo.files.sections.file'))->columns(3)->columnSpanFull()->schema([
                Select::make('file_id')
                    ->label(__('seo.files.fields.file'))
                    ->options(fn (): array => $this->fileOptions())
                    ->live()
                    ->afterStateUpdated(fn (?int $state) => $this->loadFile($state))
                    ->selectablePlaceholder(false)
                    ->required(),
                Select::make('mode')
                    ->disabled(fn (): bool => ! $this->canWriteCurrent())
                    ->label(__('seo.files.fields.mode'))
                    ->options(fn (): array => $this->modeOptions())
                    ->live()
                    ->afterStateUpdated(fn () => $this->refreshPreview())
                    ->selectablePlaceholder(false)
                    ->required(),
                Toggle::make('is_enabled')
                    ->disabled(fn (): bool => ! $this->canWriteCurrent())
                    ->label(__('seo.files.fields.enabled'))
                    ->live()
                    ->afterStateUpdated(fn () => $this->refreshPreview())
                    ->inline(false),
            ]),
            Section::make(__('seo.files.sections.content'))->columnSpan(1)->schema([
                Textarea::make('content_before')
                    ->disabled(fn (): bool => ! $this->canWriteCurrent())
                    ->label(fn (): string => $this->mode() === TextFileMode::Manual ? __('seo.files.fields.body') : __('seo.files.fields.before'))
                    ->rows(10)
                    ->extraInputAttributes(['spellcheck' => 'false', 'wrap' => 'off', 'class' => 'font-mono'])
                    ->live(debounce: 500)
                    ->afterStateUpdated(fn () => $this->refreshPreview())
                    ->maxLength(200000)
                    ->visible(fn (): bool => $this->mode() !== TextFileMode::Generated),
                Textarea::make('content_after')
                    ->disabled(fn (): bool => ! $this->canWriteCurrent())
                    ->label(__('seo.files.fields.after'))
                    ->rows(6)
                    ->extraInputAttributes(['spellcheck' => 'false', 'wrap' => 'off', 'class' => 'font-mono'])
                    ->live(debounce: 500)
                    ->afterStateUpdated(fn () => $this->refreshPreview())
                    ->maxLength(200000)
                    ->visible(fn (): bool => $this->mode() === TextFileMode::GeneratedPlusManual),
                Text::make(fn (): string => $this->generatedNotice())
                    ->color('gray')
                    ->visible(fn (): bool => $this->mode() === TextFileMode::Generated),
                Actions::make([
                    Action::make('resetDefault')
                        ->label(__('seo.files.actions.reset'))
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->visible(fn (): bool => $this->canWriteCurrent())
                        ->schema(fn (): array => $this->sudoFields())
                        ->action(fn (array $data) => $this->resetToDefault($data)),
                ])->key('reset-actions'),
            ]),
            Section::make(__('seo.files.sections.preview'))->columnSpan(1)->schema([
                Textarea::make('preview')
                    ->label(__('seo.files.sections.preview'))
                    ->hiddenLabel()
                    ->rows(18)
                    ->readOnly()
                    ->dehydrated(false)
                    ->extraInputAttributes(['spellcheck' => 'false', 'wrap' => 'off', 'class' => 'font-mono']),
                Text::make(fn (): string => $this->sizeNote())->color('gray'),
                Text::make(fn (): string => implode(' ', $this->check()->errors))->color('danger')
                    ->visible(fn (): bool => $this->check()->errors !== []),
                Text::make(fn (): string => implode(' ', $this->check()->warnings))->color('warning')
                    ->visible(fn (): bool => $this->check()->warnings !== []),
            ]),
            Section::make(__('seo.files.sections.versions'))->columnSpanFull()->collapsed()->columns(2)->schema([
                Select::make('restore_version')
                    ->disabled(fn (): bool => ! $this->canWriteCurrent())
                    ->label(__('seo.files.fields.restore_version'))
                    ->options(fn (): array => $this->versionOptions())
                    ->placeholder(__('seo.files.fields.pick_version')),
                Actions::make([
                    Action::make('restore')
                        ->label(__('seo.files.actions.restore'))
                        ->icon(Heroicon::OutlinedClock)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->visible(fn (): bool => $this->canWriteCurrent())
                        ->schema(fn (): array => $this->sudoFields())
                        ->action(fn (array $data) => $this->restoreVersion($data)),
                ])->key('restore-actions')->verticallyAlignEnd(),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('seo.files.actions.save'))
                            ->submit('save')
                            ->visible(fn (): bool => $this->canWriteCurrent())
                            ->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')
                ->label(__('seo.files.actions.open'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): ?string => ($file = $this->file()) ? app(SiteIdentity::class)->url($file->path) : null, shouldOpenInNewTab: true),
            Action::make('addLocale')
                ->label(__('seo.files.actions.add_locale'))
                ->icon(Heroicon::OutlinedLanguage)
                ->color('gray')
                ->authorize(Permission::GeoFilesManage)
                ->visible(fn (): bool => ($file = $this->file()) !== null && $file->key->supportsLocaleVariants() && $file->locale === null)
                ->schema([
                    Select::make('locale')
                        ->label(__('seo.files.fields.locale'))
                        ->options(fn (): array => $this->availableLocaleOptions())
                        ->required(),
                ])
                ->action(fn (array $data) => $this->addLocaleVariant($data['locale'])),
            Action::make('createCustom')
                ->label(__('seo.files.actions.create_custom'))
                ->icon(Heroicon::OutlinedPlus)
                ->authorize('create', SeoTextFile::class)
                ->visible(fn (): bool => SeoTextFile::query()->where('key', TextFileKey::Custom->value)->count() < (int) config('seo.custom_files_max'))
                ->schema([
                    TextInput::make('path')
                        ->label(__('seo.files.fields.path'))
                        ->placeholder('brand.txt')
                        ->required()
                        ->rule(new TextFilePathRule),
                ])
                ->action(fn (array $data) => $this->createCustom($data['path'])),
            Action::make('deleteCustom')
                ->label(__('seo.files.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->file()?->key === TextFileKey::Custom && $this->canWriteCurrent())
                ->schema(fn (): array => SudoMode::fields())
                ->action(fn (array $data) => $this->deleteCustom($data)),
        ];
    }

    public function save(): void
    {
        $file = $this->file();

        if ($file === null) {
            return;
        }

        Gate::authorize('update', $file);

        if ($this->requiresSudo($file) && ! $this->ensureSudo('save')) {
            return;
        }

        $state = $this->form->getState();

        $validation = $this->check();

        if (! $validation->passes()) {
            Notification::make()->danger()->title(__('seo.files.notifications.invalid'))->body(implode(' ', $validation->errors))->send();

            return;
        }

        $file->fill([
            'mode' => $state['mode'],
            'is_enabled' => (bool) $state['is_enabled'],
            'content_before' => $state['content_before'] ?? null,
            'content_after' => $state['content_after'] ?? null,
        ])->save();

        $this->form->fill($this->stateFor($file->refresh()));

        Notification::make()->success()->title(__('seo.files.notifications.saved'))->send();
    }

    private function loadFile(?int $id): void
    {
        $file = $id ? SeoTextFile::query()->find($id) : null;

        if ($file !== null) {
            $this->form->fill($this->stateFor($file));
        }
    }

    /** Önizleme yalnızca gösterimdir: doğrulama ve kayıt bu değeri okumaz, içeriği sunucuda yeniden üretir. */
    private function refreshPreview(): void
    {
        $this->data['preview'] = $this->draft() ? app(TextFileRenderer::class)->render($this->draft()) : '';
    }

    /** Kaydedilmemiş form durumundan geçici model kurar (önizleme ve doğrulama için). */
    private function draft(): ?SeoTextFile
    {
        $file = $this->file();

        if ($file === null) {
            return null;
        }

        return $file->replicate()->forceFill([
            'mode' => $this->data['mode'] ?? $file->mode,
            'is_enabled' => (bool) ($this->data['is_enabled'] ?? $file->is_enabled),
            'content_before' => $this->data['content_before'] ?? null,
            'content_after' => $this->data['content_after'] ?? null,
        ]);
    }

    private function check(): TextFileValidation
    {
        $draft = $this->draft();

        if ($draft === null) {
            return new TextFileValidation;
        }

        $digest = sha1(json_encode([$this->fileId, $draft->mode, $draft->is_enabled, $draft->content_before, $draft->content_after], JSON_THROW_ON_ERROR));

        if ($this->validationMemo !== null && $this->validationMemo[0] === $digest) {
            return $this->validationMemo[1];
        }

        $result = $this->validateDraft($draft);

        $this->validationMemo = [$digest, $result];

        return $result;
    }

    /** Verilen taslağı (kaydedilmemiş model) dosya türüne uygun doğrulayıcıdan geçirir. */
    private function validateDraft(SeoTextFile $draft): TextFileValidation
    {
        // İstemciden gelen `preview` değerine güvenilmez: denetlenen metin her seferinde sunucuda üretilir.
        $rendered = app(TextFileRenderer::class)->render($draft);

        return match ($draft->key) {
            TextFileKey::Robots => (new RobotsValidator)->validate($rendered),
            TextFileKey::Llms, TextFileKey::LlmsFull => (new LlmsValidator)->validate($rendered),
            TextFileKey::Ads, TextFileKey::AppAds => (new AdsTxtValidator)->validate($rendered),
            TextFileKey::Security => $draft->is_enabled
                ? (new SecurityTxtValidator)->validate(array_values(array_filter(app(SeoSettings::class)->security_contacts, is_string(...))), app(SeoSettings::class)->security_expires)
                : new TextFileValidation,
            default => new TextFileValidation,
        };
    }

    /**
     * Sıfırlama ve sürüm geri yükleme, kayıttaki içerik doğrulamasından geçirilir; hatalıysa kayıt yapılmaz.
     * Kayıt anındaki doğrulayıcı kuralları sürüm alındığı günden farklı olabilir.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function passesValidation(SeoTextFile $file, array $attributes): bool
    {
        $validation = $this->validateDraft($file->replicate()->forceFill($attributes));

        if ($validation->passes()) {
            return true;
        }

        Notification::make()->danger()->title(__('seo.files.notifications.invalid'))->body(implode(' ', $validation->errors))->send();

        return false;
    }

    /** @param  array<string, mixed>  $data */
    private function resetToDefault(array $data): void
    {
        $file = $this->file();

        Gate::authorize('update', $file);

        if ($this->requiresSudo($file) && ! SudoMode::verify($data)) {
            return;
        }

        $defaults = [
            'mode' => $this->defaultMode($file->key),
            'content_before' => null,
            'content_after' => null,
        ];

        if (! $this->passesValidation($file, $defaults)) {
            return;
        }

        $file->fill($defaults)->save();

        $this->form->fill($this->stateFor($file->refresh()));

        Notification::make()->success()->title(__('seo.files.notifications.reset'))->send();
    }

    /** @param  array<string, mixed>  $data */
    private function restoreVersion(array $data): void
    {
        Gate::authorize('update', $this->file());

        if ($this->requiresSudo($this->file()) && ! SudoMode::verify($data)) {
            return;
        }

        $versionId = $this->data['restore_version'] ?? null;
        $version = filled($versionId)
            ? SeoTextFileVersion::query()->where('seo_text_file_id', $this->file()?->id)->find((int) $versionId)
            : null;

        if ($version === null) {
            return;
        }

        $file = $this->file();
        $restored = [
            'mode' => $version->mode,
            'content_before' => $version->content_before,
            'content_after' => $version->content_after,
        ];

        if (! $this->passesValidation($file, $restored)) {
            return;
        }

        $file->versionNote = __('seo.files.notifications.restored_note', ['version' => $version->version]);
        $file->fill($restored)->save();

        $this->form->fill($this->stateFor($file->refresh()));

        Notification::make()->success()->title(__('seo.files.notifications.restored'))->send();
    }

    private function addLocaleVariant(string $locale): void
    {
        Gate::authorize(Permission::GeoFilesManage->value);

        $base = $this->file();
        $directory = $base->key === TextFileKey::Llms ? 'llms' : 'llms-full';

        $path = "{$directory}/{$locale}.txt";

        $existing = SeoTextFile::query()->where('path', $path)->first();

        // Yol başka bir kayda (ör. aynı adı almış özel dosya) aitse onu dil varyantı gibi açmak yerine durdurulur.
        if ($existing !== null && ($existing->key !== $base->key || $existing->locale !== $locale)) {
            Notification::make()->danger()->title(__('seo.validation.path.taken'))->send();

            return;
        }

        $variant = $existing ?? SeoTextFile::register([
            'key' => $base->key,
            'path' => $path,
            'title' => $path,
            'mode' => TextFileMode::GeneratedPlusManual,
            'locale' => $locale,
        ]);

        $this->form->fill($this->stateFor($variant));
    }

    private function createCustom(string $path): void
    {
        Gate::authorize('create', SeoTextFile::class);

        $file = SeoTextFile::register([
            'key' => TextFileKey::Custom,
            'path' => $path,
            'title' => $path,
            'mode' => TextFileMode::Manual,
        ]);

        $this->form->fill($this->stateFor($file));
    }

    /** @param  array<string, mixed>  $data */
    private function deleteCustom(array $data): void
    {
        $file = $this->file();

        Gate::authorize('delete', $file);

        if (! SudoMode::verify($data)) {
            return;
        }

        $file->delete();
        $this->mount();

        Notification::make()->success()->title(__('seo.files.notifications.deleted'))->send();
    }

    /**
     * Kritik dosyalar (robots, security, ads, app-ads) parola yeniden doğrulaması (sudo) ister.
     * Özel dosya silme de sudo ister (eylemi kendi başına doğrular).
     */
    private function requiresSudo(?SeoTextFile $file): bool
    {
        return $file?->key->isCritical() ?? false;
    }

    /**
     * Eylem modalına eklenecek parola alanı: yalnız kritik dosyalarda ve pencere kapalıyken gösterilir.
     *
     * @return list<TextInput>
     */
    private function sudoFields(): array
    {
        return $this->requiresSudo($this->file()) ? SudoMode::fields() : [];
    }

    /** Seçili dosyayı değiştirmek gerekli izne (kritik dosyalarda kritik izne) bağlıdır. */
    public function canWriteCurrent(): bool
    {
        $file = $this->file();

        return $file !== null && Gate::allows('update', $file);
    }

    /** Seçili dosya; form kapanışları çizim başına onlarca kez sorduğu için istek içinde bellekte tutulur. */
    private function file(): ?SeoTextFile
    {
        if (! $this->fileId) {
            return null;
        }

        if ($this->fileMemo === null || $this->fileMemo[0] !== $this->fileId) {
            $this->fileMemo = [$this->fileId, SeoTextFile::query()->find($this->fileId)];
        }

        return $this->fileMemo[1];
    }

    private function mode(): TextFileMode
    {
        $mode = $this->data['mode'] ?? null;

        return $mode instanceof TextFileMode ? $mode : (TextFileMode::tryFrom((string) $mode) ?? TextFileMode::Manual);
    }

    /** @return array<string, mixed> */
    private function stateFor(SeoTextFile $file): array
    {
        $this->fileId = $file->id;
        $this->data = [
            'file_id' => $file->id,
            'mode' => $file->mode->value,
            'is_enabled' => $file->is_enabled,
            'content_before' => $file->content_before,
            'content_after' => $file->content_after,
            'restore_version' => null,
        ];
        $this->refreshPreview();

        return $this->data;
    }

    /** @return array<int, string> */
    private function fileOptions(): array
    {
        return SeoTextFile::query()->orderByRaw("`key` = 'custom'")->orderBy('path')->get()
            ->mapWithKeys(fn (SeoTextFile $file): array => [$file->id => '/'.$file->path.' - '.$file->key->label()])
            ->all();
    }

    /** @return array<string, string> */
    private function modeOptions(): array
    {
        $key = $this->file()?->key;
        $modes = in_array($key, [TextFileKey::Ads, TextFileKey::AppAds, TextFileKey::Custom], true)
            ? [TextFileMode::Manual]
            : TextFileMode::cases();

        return collect($modes)->mapWithKeys(fn (TextFileMode $mode): array => [$mode->value => $mode->label()])->all();
    }

    /** @return array<int, string> */
    private function versionOptions(): array
    {
        return SeoTextFileVersion::query()
            ->where('seo_text_file_id', $this->file()?->id)
            ->with('author')
            ->orderByDesc('version')
            ->limit((int) config('seo.versions_keep'))
            ->get()
            ->mapWithKeys(fn (SeoTextFileVersion $version): array => [
                $version->id => 'v'.$version->version.' - '.$version->created_at?->format('Y-m-d H:i').($version->author ? ' - '.$version->author->name : '').($version->note ? ' ('.$version->note.')' : ''),
            ])
            ->all();
    }

    /** @return array<string, string> */
    private function availableLocaleOptions(): array
    {
        $taken = SeoTextFile::query()->where('key', $this->file()?->key->value)->whereNotNull('locale')->pluck('locale')->all();

        return array_diff_key((array) config('locales.supported'), array_flip($taken));
    }

    private function defaultMode(TextFileKey $key): TextFileMode
    {
        return match ($key) {
            TextFileKey::Ads, TextFileKey::AppAds, TextFileKey::Custom => TextFileMode::Manual,
            TextFileKey::Security => TextFileMode::Generated,
            default => TextFileMode::GeneratedPlusManual,
        };
    }

    private function generatedNotice(): string
    {
        return $this->file()?->key === TextFileKey::Security
            ? __('seo.files.hints.security_generated')
            : __('seo.files.hints.generated');
    }

    private function sizeNote(): string
    {
        $preview = (string) ($this->data['preview'] ?? '');

        return __('seo.files.hints.size', ['chars' => mb_strlen($preview), 'bytes' => strlen($preview)]);
    }
}
