<?php

namespace App\Filament\Resources\Licensing\LicenseReleases\Schemas;

use App\Services\Licensing\Release\ReleaseChannel;
use App\Services\Licensing\Release\ReleaseVersion;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Sürüm formu. Paket yalnızca oluşturmada yüklenir (yeniden yükleme aynı sürüm numarasıyla yeni kayıt açar ve
 * taslak/başarısız kaydın yerine geçer). Paket dosyası özel diske, özgün adıyla `ReleasePublisher` tarafından yazılır.
 */
class LicenseReleaseForm
{
    /** Yönetici notunun ve değişiklik günlüğü metninin en uzun hâli (`ReleasePublisher` ile aynı sınırlar). */
    private const MAX_NOTES = 2000;

    private const MAX_CHANGELOG = 20000;

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make(__('license_panel.sections.release'))->columns(1)->schema([
                TextInput::make('version')
                    ->label(__('license_panel.fields.version'))
                    ->placeholder('1.4.0')
                    ->required()
                    ->regex(ReleaseVersion::PATTERN)
                    ->maxLength(32)
                    ->extraInputAttributes(['class' => 'font-mono'])
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('min_from_version')
                    ->label(__('license_panel.fields.min_from_version'))
                    ->helperText(__('license_panel.help.min_from_version'))
                    ->regex(ReleaseVersion::PATTERN)
                    ->maxLength(32)
                    ->extraInputAttributes(['class' => 'font-mono']),
                Select::make('channel')
                    ->label(__('license_panel.fields.channel'))
                    ->options(ReleaseChannel::class)
                    ->default(ReleaseChannel::Stable->value)
                    ->required()
                    ->selectablePlaceholder(false),
                TextInput::make('rollout_percent')
                    ->label(__('license_panel.fields.rollout_percent'))
                    ->helperText(__('license_panel.help.rollout_percent'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(100)
                    ->default(100)
                    ->required()
                    ->suffix('%'),
                Textarea::make('release_notes')->label(__('license_panel.fields.release_notes'))->maxLength(self::MAX_NOTES)->rows(3),
                FileUpload::make('package')
                    ->label(__('license_panel.fields.package'))
                    ->helperText(__('license_panel.help.package'))
                    ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])
                    ->maxSize((int) (config('licensing.download.max_bytes') / 1024))
                    ->storeFiles(false)
                    ->required()
                    ->visibleOn('create'),
            ]),
            Section::make(__('license_panel.sections.changelog'))->description(__('license_panel.help.changelog'))->columns(1)->schema(self::changelogFields()),
        ]);
    }

    /**
     * Desteklenen her dil için bir değişiklik günlüğü alanı (`changelog.<dil>`).
     *
     * @return list<Textarea>
     */
    private static function changelogFields(): array
    {
        $fields = [];

        foreach ((array) config('locales.supported') as $locale => $name) {
            $fields[] = Textarea::make('changelog.'.$locale)
                ->label($name.' ('.strtoupper((string) $locale).')')
                ->maxLength(self::MAX_CHANGELOG)
                ->rows(4);
        }

        return $fields;
    }
}
