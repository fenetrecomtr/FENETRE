<?php

namespace App\Filament\Forms\Cms;

use App\Support\Media\MediaFolders;
use App\Support\Media\MediaUploader;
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
 * Medya kütüphanesinden görsel (ya da `documents: true` ile belge) seçici. Değer, kütüphane kaydının kimliğidir (`media.id`); içerik ve
 * blok verisi görseli bu kimlikle anar. Yetkisi olan kullanıcı seçiciden yeni görsel de yükleyebilir:
 * dosya özgün adıyla saklanır ve beş dilin tamamında alternatif metin girilmesi zorunludur.
 */
final class MediaPicker
{
    public static function make(string $name, bool $documents = false): Select
    {
        return Select::make($name)
            ->searchable()
            ->preload(false)
            ->getSearchResultsUsing(fn (string $search): array => self::query($documents)
                ->where('file_name', 'like', '%'.$search.'%')
                ->limit(30)
                ->pluck('file_name', 'id')
                ->all())
            ->getOptionLabelUsing(fn (mixed $value): ?string => self::query($documents)->whereKey($value)->value('file_name'))
            ->options(fn (): array => self::query($documents)->limit(30)->pluck('file_name', 'id')->all())
            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) $state : null)
            ->createOptionForm(self::uploadForm($documents))
            ->createOptionUsing(fn (array $data): int => self::upload($data, $documents)->getKey())
            ->createOptionAction(fn (Action $action): Action => $action
                ->tooltip(__('cms_panel.media.upload'))
                ->visible(fn (): bool => Gate::allows('create', Media::class)));
    }

    /** @return Builder<Media> */
    private static function query(bool $documents): Builder
    {
        $query = Media::query()->latest('id');

        return $documents
            ? $query->where('collection_name', MediaFolders::DOCUMENT_COLLECTION)
            : $query->whereIn('collection_name', MediaFolders::imageCollections())->whereIn('mime_type', MediaUploader::IMAGE_TYPES);
    }

    /**
     * Yükleme formu. Görselde: dosya + koleksiyon + her dil için alternatif metin. Belgede: yalnız dosya (koleksiyon
     * sabit `cms-downloads`; alternatif metin yoktur).
     *
     * @return list<mixed>
     */
    public static function uploadForm(bool $documents = false): array
    {
        if ($documents) {
            return [
                FileUpload::make('file')
                    ->label(__('cms_panel.media.document'))
                    ->storeFiles(false)
                    ->preventFilePathTampering()
                    ->preserveFilenames()
                    ->acceptedFileTypes(array_keys(MediaUploader::DOCUMENT_EXTENSIONS))
                    ->maxSize(MediaUploader::MAX_KILOBYTES)
                    ->required(),
            ];
        }

        return [
            FileUpload::make('file')
                ->label(__('cms_panel.media.file'))
                ->storeFiles(false)
                // Durumdaki bir yol, geçici yüklemeye izlenemiyorsa reddedilir: istemci özel diskteki başka bir dosyayı gösteremez.
                ->preventFilePathTampering()
                ->preserveFilenames()
                ->image()
                ->acceptedFileTypes(MediaUploader::IMAGE_TYPES)
                ->maxSize(MediaUploader::MAX_KILOBYTES)
                ->required(),
            Select::make('collection')
                ->label(__('cms_panel.media.collection'))
                ->options(self::collectionOptions(MediaFolders::imageCollections()))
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

    /**
     * @param  list<string>|null  $collections  Listelenecek koleksiyonlar; verilmezse tüm kütüphane koleksiyonları.
     * @return array<string, string> Koleksiyon adı => çevrilmiş ad.
     */
    public static function collectionOptions(?array $collections = null): array
    {
        return collect($collections ?? MediaUploader::COLLECTIONS)
            ->mapWithKeys(fn (string $collection): array => [$collection => __('cms_panel.media.collections.'.$collection)])
            ->all();
    }

    /**
     * Yükleme formu verisinden kütüphane kaydı oluşturur.
     *
     * @param  array<string, mixed>  $data
     */
    public static function upload(array $data, bool $documents = false): Media
    {
        abort_unless(Gate::allows('create', Media::class), 403);

        $file = Arr::first(Arr::wrap($data['file']));

        abort_unless($file instanceof UploadedFile, 422);

        return app(MediaUploader::class)->store(
            $file,
            $documents ? [] : (array) $data['alt'],
            $documents ? MediaFolders::DOCUMENT_COLLECTION : (string) ($data['collection'] ?? 'cms-pages'),
        );
    }
}
