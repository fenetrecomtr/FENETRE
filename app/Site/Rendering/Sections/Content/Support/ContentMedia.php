<?php

namespace App\Site\Rendering\Sections\Content\Support;

use App\Support\Media\MediaFolders;
use Illuminate\Support\Number;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Medya kütüphanesi kaydını (blokta saklanan sayısal kimlik) görünüm verisine çevirir. Dosya özgün adı ve
 * adresiyle gelir; kayıt silinmişse null döner ve ilgili blok basılmaz.
 */
final class ContentMedia
{
    /** MIME türünün başı / tam değeri => Heroicons adı. */
    private const ICONS = [
        'application/pdf' => 'document-text',
        'application/zip' => 'archive-box',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'document-text',
        'application/x-zip-compressed' => 'archive-box',
        'application/vnd.ms-excel' => 'table-cells',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'table-cells',
        'text/csv' => 'table-cells',
        'image/' => 'photo',
    ];

    public function find(mixed $id): ?Media
    {
        $id = is_numeric($id) ? (int) $id : 0;

        // Yalnız genel site kütüphanesi koleksiyonları: özel destek ekleri blok verisiyle sayfaya basılamaz.
        return $id > 0 ? Media::query()->whereIn('collection_name', MediaFolders::siteCollections())->find($id) : null;
    }

    /**
     * Görsel verisi: adres ve (biliniyorsa) ölçüler; ölçü, yerleşim kaymasını önlemek için `width`/`height` olarak basılır.
     *
     * @return array{url: string, width: int|null, height: int|null}|null
     */
    public function image(mixed $id): ?array
    {
        $media = $this->find($id);

        // Belge koleksiyonundaki bir kayıt görsel olarak basılmaz.
        if ($media === null || ! str_starts_with((string) $media->mime_type, 'image/')) {
            return null;
        }

        $width = (int) $media->getCustomProperty('width');
        $height = (int) $media->getCustomProperty('height');

        return [
            'url' => $media->getUrl(),
            'width' => $width > 0 && $height > 0 ? $width : null,
            'height' => $width > 0 && $height > 0 ? $height : null,
        ];
    }

    /**
     * İndirilebilir dosya verisi: adres, özgün dosya adı, tür (uzantı), biçimli boyut ve ikon.
     *
     * @return array{url: string, file_name: string, type: string, size: string, mime: string, icon: string}|null
     */
    public function file(mixed $id, string $locale): ?array
    {
        $media = $this->find($id);

        if ($media === null) {
            return null;
        }

        return [
            'url' => $media->getUrl(),
            'file_name' => $media->file_name,
            'type' => strtoupper(pathinfo($media->file_name, PATHINFO_EXTENSION)),
            'size' => (string) Number::withLocale($locale, fn (): string => Number::fileSize((int) $media->size, precision: 1)),
            'mime' => (string) $media->mime_type,
            'icon' => $this->icon((string) $media->mime_type),
        ];
    }

    private function icon(string $mime): string
    {
        foreach (self::ICONS as $needle => $icon) {
            if ($mime === $needle || (str_ends_with($needle, '/') && str_starts_with($mime, $needle))) {
                return $icon;
            }
        }

        return 'document';
    }
}
