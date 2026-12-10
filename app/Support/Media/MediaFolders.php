<?php

namespace App\Support\Media;

use InvalidArgumentException;

/**
 * Medya klasör haritası: dosyanın diskte hangi klasörde duracağının TEK kaynağıdır.
 *
 * Kurallar:
 *  - En çok iki seviye: üst klasör + (yalnız `blog/` altında) yazıya özgü alt klasör (`blog/<yazi-slug>/`).
 *  - Klasör adları arayüz dilinden bağımsız sabit, küçük harf ve tiredir (içerik klasörleri bilinçli olarak Türkçe adlandırılmıştır:
 *    `hizmetler/`, `erp-crm/`, `referanslar/` gibi); klasör etiketleri `lang/{dil}/site_media.php` içindedir.
 *  - Medya koleksiyonları (panelde "Klasör" seçimi) varsayılan klasörlerine buradan eşlenir.
 *  - Klasör, medya kaydının `folder` özel özelliğinde saklanır; yoksa (eski kayıt) dosya eski kimlik yolunda kalır
 *    ve `site:media-relayout` komutuyla taşınır.
 */
final class MediaFolders
{
    /** Genel kullanım görselleri. */
    public const GENERAL = 'genel';

    /** Logo, favicon ve paylaşım (OG) varsayılanı. */
    public const BRAND = 'marka';

    /** PWA / uygulama ikonu kaynakları. */
    public const ICONS = 'ikon';

    public const CORPORATE = 'kurumsal';

    public const SERVICES = 'hizmetler';

    public const ERP_CRM = 'erp-crm';

    public const REFERENCES = 'referanslar';

    public const PROJECTS = 'projeler';

    /** Blog görselleri; yazıya özgü dosyalar `blog/<yazi-slug>/` altında durur. */
    public const BLOG = 'blog';

    /** İndirilebilir belgeler (PDF, ZIP, Excel, Word, CSV); görsel olmayan tek klasör. */
    public const DOCUMENTS = 'belgeler';

    /** Belge koleksiyonunun adı: `download` bloğu yalnız bu koleksiyondaki kayıtları seçer. */
    public const DOCUMENT_COLLECTION = 'cms-downloads';

    /** Tüm üst klasörler (panel ve belgeleme sırası). */
    public const ALL = [
        self::GENERAL, self::BRAND, self::ICONS, self::CORPORATE, self::SERVICES,
        self::ERP_CRM, self::REFERENCES, self::PROJECTS, self::BLOG, self::DOCUMENTS,
    ];

    /** Medya koleksiyonu => varsayılan klasör. */
    public const COLLECTIONS = [
        'site-brand' => self::BRAND,
        'cms-pages' => self::GENERAL,
        'cms-posts' => self::BLOG,
        'cms-authors' => self::CORPORATE,
        'cms-screenshots' => self::ERP_CRM,
        'cms-catalog' => self::SERVICES,
        self::DOCUMENT_COLLECTION => self::DOCUMENTS,
    ];

    /** Yazı alt klasörünün adı: küçük harf, rakam ve tire. */
    private const POST_SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';

    /**
     * Genel site kütüphanesinin koleksiyonları. Başka koleksiyonlardaki kayıtlar (ör. özel diskteki destek ekleri) sayfa
     * içeriğinde ya da blok verisinde asla çözülmez.
     *
     * @return list<string>
     */
    public static function siteCollections(): array
    {
        return array_keys(self::COLLECTIONS);
    }

    /**
     * Görsel koleksiyonları: belge koleksiyonu dışındaki tüm site koleksiyonları.
     *
     * @return list<string>
     */
    public static function imageCollections(): array
    {
        return array_values(array_diff(self::siteCollections(), [self::DOCUMENT_COLLECTION]));
    }

    /** Koleksiyonun varsayılan klasörü; koleksiyon site kütüphanesine ait değilse null. */
    public static function forCollection(string $collection): ?string
    {
        return self::COLLECTIONS[$collection] ?? null;
    }

    /** Yazıya özgü klasör (`blog/<yazi-slug>`); slug temizlenir. */
    public static function forPost(string $slug): string
    {
        return self::BLOG.'/'.FileNamer::slug($slug);
    }

    /** Klasör haritasına uygun mu (üst klasör ya da `blog/<yazi-slug>`)? Yol atlatma karakterleri geçersizdir. */
    public static function isValid(string $folder): bool
    {
        return in_array($folder, self::ALL, true)
            || preg_match('#^'.self::BLOG.'/'.self::POST_SLUG.'$#', $folder) === 1;
    }

    /**
     * Klasörün disk üzerindeki dizini (kütüphane öneki ayarlıysa önekle).
     *
     * @throws InvalidArgumentException Klasör haritada yoksa.
     */
    public static function directory(string $folder): string
    {
        if (! self::isValid($folder)) {
            throw new InvalidArgumentException('Geçersiz medya klasörü: '.$folder);
        }

        $prefix = (string) config('media-library.prefix', '');

        return $prefix === '' ? $folder : trim($prefix, '/').'/'.$folder;
    }

    /**
     * Üst klasörlerin çevrilmiş etiketleri.
     *
     * @return array<string, string> Klasör => etiket.
     */
    public static function labels(): array
    {
        return collect(self::ALL)->mapWithKeys(fn (string $folder): array => [$folder => __('site_media.folders.'.$folder)])->all();
    }
}
