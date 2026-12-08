<?php

namespace App\Filament\Resources\Licensing\LicenseReleases\Schemas;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\LicenseCheckLog;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseAttributes;
use App\Services\Licensing\Release\ReleaseChannel;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/** Sürüm ayrıntısı: paket özeti, inceleme sonucu, değişiklik günlüğü (5 dil) ve indirme istatistiği. */
class LicenseReleaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('license_panel.sections.release'))->columns(3)->schema([
                TextEntry::make('version')->label(__('license_panel.fields.version'))->fontFamily(FontFamily::Mono),
                TextEntry::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextEntry::make('channel')
                    ->label(__('license_panel.fields.channel'))
                    ->badge()
                    ->state(fn (LicenseRelease $record): string => ReleaseAttributes::channel($record)->value)
                    ->formatStateUsing(fn (string $state): string => ReleaseChannel::from($state)->getLabel())
                    ->color(fn (string $state): string => ReleaseChannel::from($state)->getColor()),
                TextEntry::make('min_from_version')->label(__('license_panel.fields.min_from_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('package_size')->label(__('license_panel.fields.package_size'))->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Number::fileSize($state)),
                TextEntry::make('published_at')->label(__('license_panel.fields.published_at'))->dateTime()->placeholder('—'),
                TextEntry::make('sha256')->label(__('license_panel.fields.sha256'))->fontFamily(FontFamily::Mono)->copyable()->columnSpanFull()->placeholder('—'),
                TextEntry::make('release_notes')->label(__('license_panel.fields.release_notes'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('failure_reason')
                    ->label(__('license_panel.fields.failure_reason'))
                    ->formatStateUsing(fn (string $state): string => __('license_releases.errors.'.$state))
                    ->color('danger')
                    ->visible(fn (LicenseRelease $record): bool => filled($record->failure_reason))
                    ->columnSpanFull(),
                TextEntry::make('withdrawn_reason')->label(__('license_panel.fields.withdrawn_reason'))->visible(fn (LicenseRelease $record): bool => filled($record->withdrawn_reason))->columnSpanFull(),
            ]),
            Section::make(__('license_panel.sections.inspection'))->columns(3)->schema([
                TextEntry::make('inspection.entry_count')->label(__('license_panel.fields.entry_count'))->placeholder('—'),
                TextEntry::make('inspection.unpacked_bytes')->label(__('license_panel.fields.unpacked_bytes'))->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Number::fileSize($state))->placeholder('—'),
                TextEntry::make('inspection.version_marker')->label(__('license_panel.fields.version_marker'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('inspection.delete_paths')->label(__('license_panel.fields.delete_paths'))->listWithLineBreaks()->fontFamily(FontFamily::Mono)->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(__('license_panel.sections.changelog'))->schema(self::changelogEntries()),
            Section::make(__('license_panel.sections.downloads'))->columns(2)->schema([
                TextEntry::make('downloads_count')
                    ->label(__('license_panel.fields.downloads_count'))
                    ->state(fn (LicenseRelease $record): int => self::downloads($record)->count()),
                TextEntry::make('recent_downloads')
                    ->label(__('license_panel.fields.recent_downloads'))
                    ->state(fn (LicenseRelease $record): array => self::recentDownloads($record))
                    ->listWithLineBreaks()
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—'),
            ]),
        ]);
    }

    /**
     * Desteklenen her dil için bir değişiklik günlüğü satırı.
     *
     * @return list<TextEntry>
     */
    private static function changelogEntries(): array
    {
        $entries = [];

        foreach ((array) config('locales.supported') as $locale => $name) {
            $entries[] = TextEntry::make('changelog_'.$locale)
                ->label($name)
                ->state(fn (LicenseRelease $record): ?string => ReleaseAttributes::changelog($record)[$locale] ?? null)
                ->placeholder('—')
                ->prose();
        }

        return $entries;
    }

    /** @return list<string> Son indirmeler: "alan adı · zaman". */
    private static function recentDownloads(LicenseRelease $release): array
    {
        $lines = [];

        foreach (self::downloads($release)->latest('created_at')->limit(10)->get() as $log) {
            $lines[] = ($log->domain ?? '—').' · '.$log->created_at->toDateTimeString();
        }

        return $lines;
    }

    /**
     * Başarılı paket indirmeleri (`update/package` + `active`) günlükten sayılır.
     *
     * @return Builder<LicenseCheckLog>
     */
    private static function downloads(LicenseRelease $release): Builder
    {
        return LicenseCheckLog::query()
            ->where('release_id', $release->getKey())
            ->where('endpoint', LicenseEndpoint::UpdatePackage)
            ->where('outcome', CheckOutcome::Active);
    }
}
