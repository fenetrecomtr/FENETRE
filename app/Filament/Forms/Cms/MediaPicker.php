<?php

namespace App\Filament\Forms\Cms;

use App\Filament\Resources\Cms\Media\MediaUploader;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Medya kütüphanesinden görsel seçici. Değer, kütüphane kaydının kimliğidir (`media.id`); içerik ve
 * blok verisi görseli bu kimlikle anar. Yetkisi olan kullanıcı seçiciden yeni görsel de yükleyebilir:
 * dosya özgün adıyla saklanır ve beş dilin tamamında alternatif metin girilmesi zorunludur.
 */
final class MediaPicker
{
    public static function make(string $name): Select
    {
        return Select::make($name)
            ->searchable()
            ->preload(false)
            ->getSearchResultsUsing(fn (string $search): array => self::query()
                ->where('file_name', 'like', '%'.$search.'%')
                ->limit(30)
                ->pluck('file_name', 'id')
                ->all())
            ->getOptionLabelUsing(fn (mixed $value): ?string => Media::query()->find($value)?->file_name)
            ->options(fn (): array => self::query()->limit(30)->pluck('file_name', 'id')->all())
            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) $state : null)
            ->createOptionForm(self::uploadForm())
            ->createOptionUsing(fn (array $data): int => self::upload($data)->getKey())
            ->createOptionAction(fn (Action $action): Action => $action
                ->tooltip(__('cms_panel.media.upload'))
                ->visible(fn (): bool => Gate::allows('create', Media::class)));
    }

    /** @return Builder<Media> */
    private static function query(): Builder
    {
        return Media::query()
            ->whereIn('collection_name', MediaUploader::COLLECTIONS)
            ->whereIn('mime_type', MediaUploader::IMAGE_TYPES)
            ->latest('id');
    }

    /**
     * Yükleme formu: dosya + her dil için alternatif metin.
     *
     * @return list<mixed>
     */
    public static function uploadForm(): array
    {
        return [
            FileUpload::make('file')
                ->label(__('cms_panel.media.file'))
                ->storeFiles(false)
                ->preserveFilenames()
                ->image()
                ->acceptedFileTypes(MediaUploader::IMAGE_TYPES)
                ->maxSize(MediaUploader::MAX_KILOBYTES)
                ->required(),
            Select::make('collection')
                ->label(__('cms_panel.media.collection'))
                ->options(self::collectionOptions())
                ->default('cms-pages')
                ->required()
                ->native(false),
            Section::make(__('cms_panel.media.alt_section'))
                ->description(__('cms_panel.media.alt_description'))
                ->schema(self::altFields()),
        ];
    }

    /**
     * Beş dilin alternatif metin alanları (`alt.{dil}`), hepsi zorunlu.
     *
     * @return list<Textarea>
     */
    public static function altFields(): array
    {
        $fields = [];

        foreach (config('locales.supported') as $locale => $language) {
            $fields[] = Textarea::make("alt.{$locale}")
                ->label(__('cms_panel.media.alt_for', ['language' => $language]))
                ->rows(2)
                ->maxLength(200)
                ->required();
        }

        return $fields;
    }

    /** @return array<string, string> Koleksiyon adı => çevrilmiş ad. */
    public static function collectionOptions(): array
    {
        return collect(MediaUploader::COLLECTIONS)
            ->mapWithKeys(fn (string $collection): array => [$collection => __('cms_panel.media.collections.'.$collection)])
            ->all();
    }

    /**
     * Yükleme formu verisinden kütüphane kaydı oluşturur.
     *
     * @param  array<string, mixed>  $data
     */
    public static function upload(array $data): Media
    {
        abort_unless(Gate::allows('create', Media::class), 403);

        $file = Arr::first(Arr::wrap($data['file']));

        abort_unless($file instanceof UploadedFile, 422);

        return app(MediaUploader::class)->store($file, (array) $data['alt'], (string) ($data['collection'] ?? 'cms-pages'));
    }
}
