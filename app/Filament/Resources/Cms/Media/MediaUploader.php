<?php

namespace App\Filament\Resources\Cms\Media;

use App\Models\PwaAsset;
use App\Support\Media\FileNamer;
use App\Support\Media\MediaFolders;
use App\Support\Media\UniqueFileName;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Genel site medya kütüphanesine dosya ekler. Dosya anlamlı adıyla (küçük harf, tire; rastgele/özet ad yok) ve
 * `MediaFolders` haritasındaki klasörüne saklanır; aynı klasörde aynı ad varsa mevcut dosya ezilmez, ad
 * `logo-1.webp` gibi sıra ekiyle verilir (`UniqueFileName`). Her görselin 5 dilde alternatif metni, ölçüleri ve
 * klasörü özel özelliklerde tutulur.
 *
 * Kütüphane kayıtları tek bir sahip kaydına bağlanır (`pwa_assets` tablosunda `site-media` anahtarlı satır):
 * medya, herhangi bir içerik kaydına bağlı olmadan sistem genelinde seçilebilir ve silinen içeriğle yok olmaz.
 */
final class MediaUploader
{
    /** Sahip kaydın anahtarı. */
    public const OWNER_KEY = 'site-media';

    /** Medya koleksiyonları: marka, sayfa, yazı, yazar, ekran görüntüsü, katalog (klasör eşlemesi `MediaFolders::COLLECTIONS`). */
    public const COLLECTIONS = ['site-brand', 'cms-pages', 'cms-posts', 'cms-authors', 'cms-screenshots', 'cms-catalog'];

    /** Kabul edilen görsel türleri; SVG betik taşıyabildiğinden bilerek yoktur. */
    public const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/avif'];

    /** Her görsel türünün kabul edilen dosya uzantıları (ad uzantısı içerikten tespit edilen türle eşleşmek zorundadır). */
    public const EXTENSIONS = [
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
        'image/avif' => ['avif'],
    ];

    /** Dosya boyut sınırı (kilobayt). */
    public const MAX_KILOBYTES = 10240;

    public function __construct(private readonly UniqueFileName $names) {}

    /**
     * @param  array<string, string>  $alt  Dil => alternatif metin (her desteklenen dil için dolu olmalı).
     * @param  string|null  $folder  `MediaFolders` klasörü; verilmezse koleksiyonun varsayılan klasörü.
     *
     * @throws InvalidArgumentException Tür/koleksiyon/klasör geçersizse ya da bir dilin alternatif metni boşsa.
     */
    public function store(UploadedFile $file, array $alt, string $collection = 'cms-pages', ?string $folder = null): Media
    {
        if (! in_array($collection, self::COLLECTIONS, true)) {
            throw new InvalidArgumentException(__('cms_panel.media.invalid_collection'));
        }

        $folder ??= MediaFolders::forCollection($collection);

        if ($folder === null || ! MediaFolders::isValid($folder)) {
            throw new InvalidArgumentException(__('cms_panel.media.invalid_collection'));
        }

        if (! in_array((string) $file->getMimeType(), self::IMAGE_TYPES, true)) {
            throw new InvalidArgumentException(__('cms_panel.media.invalid_type'));
        }

        $fileName = $this->names->resolve((string) config('media-library.disk_name'), $folder, $this->safeFileName($file));
        $alt = $this->completeAlt($alt);
        [$width, $height] = $this->dimensions($file);

        return $this->owner()
            ->addMedia($file)
            ->usingFileName($fileName)
            ->usingName(FileNamer::stem($fileName))
            ->withCustomProperties(['alt' => $alt, 'width' => $width, 'height' => $height, 'folder' => $folder])
            ->toMediaCollection($collection);
    }

    /**
     * İstemcinin verdiği adı güvenli bir ada çevirir: ad `FileNamer` ile temizlenir (küçük harf, tire; çift uzantı
     * `shell.php.png` -> `shell-php.png`, yol ayırıcıları ve `.php`/`.html` adları depolanan adda yer almaz) ve
     * uzantı yalnız içerikten tespit edilen türe uyan izinli uzantıdır.
     *
     * @throws InvalidArgumentException Uzantı içerik türüyle uyuşmuyorsa.
     */
    private function safeFileName(UploadedFile $file): string
    {
        $fileName = FileNamer::clean($file->getClientOriginalName());

        if (! in_array(FileNamer::extension($fileName), self::EXTENSIONS[(string) $file->getMimeType()] ?? [], true)) {
            throw new InvalidArgumentException(__('cms_panel.media.invalid_extension'));
        }

        return $fileName;
    }

    /**
     * Alternatif metinleri günceller.
     *
     * @param  array<string, string>  $alt
     */
    public function updateAlt(Media $media, array $alt): void
    {
        $media->setCustomProperty('alt', $this->completeAlt($alt))->save();
    }

    /** Sahip kayıt (yoksa oluşturulur). */
    public function owner(): PwaAsset
    {
        return PwaAsset::query()->firstOrCreate(['key' => self::OWNER_KEY]);
    }

    /**
     * @param  array<string, string>  $alt
     * @return array<string, string>
     */
    private function completeAlt(array $alt): array
    {
        $clean = [];

        foreach (array_keys(config('locales.supported')) as $locale) {
            $text = trim((string) ($alt[$locale] ?? ''));

            if ($text === '') {
                throw new InvalidArgumentException(__('cms_panel.media.alt_required', ['locale' => $locale]));
            }

            $clean[$locale] = $text;
        }

        return $clean;
    }

    /** @return array{0: int|null, 1: int|null} */
    private function dimensions(UploadedFile $file): array
    {
        $size = @getimagesize($file->getRealPath());

        return $size === false ? [null, null] : [$size[0], $size[1]];
    }
}
