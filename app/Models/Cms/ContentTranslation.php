<?php

namespace App\Models\Cms;

use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Concerns\IsPublishableTranslation;
use App\Models\Cms\Contracts\PublishableContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Dil başına içerik satırının tabanı (sayfa, yazı, katalog profili çevirisi): durum, yayın tarihleri,
 * iyimser kilit ve sürüm anlık görüntüsü alanlarını ortak sözleşmeyle sunar. Yayın akışı (`PublishingService`),
 * sürüm geçmişi ve yol dizini üç türle de bu sınıf üzerinden aynı şekilde çalışır.
 *
 * @property string $locale
 * @property PublishStatus $status
 * @property array<int, array<string, mixed>> $blocks
 * @property CarbonInterface|null $published_at
 * @property CarbonInterface|null $scheduled_at
 * @property CarbonInterface|null $content_updated_at
 * @property int $lock_version
 */
abstract class ContentTranslation extends Model
{
    use IsPublishableTranslation;

    /** Satırın ait olduğu ana içerik (sayfa, yazı, profil). */
    abstract public function content(): Model&PublishableContent;

    /** Ana içeriğe giden ilişkinin adı. */
    abstract public static function contentRelation(): string;

    /**
     * Ana içerik duruyor ve yayında olabilir mi? Silinmiş (ya da konusu pasif) içeriğin dil satırı "yayımlandı" durumunda
     * kalabilir; böyle bir satır sitede görünmez ve yeniden yayımlanamaz.
     */
    public function hasAvailableContent(): bool
    {
        return $this->getRelationValue(static::contentRelation())?->isUnavailable() === false;
    }

    /** Görünen başlık (sayfa/yazı başlığı, profil başlığı); yayın doğrulaması ve arayüz için. */
    abstract public function displayTitle(): string;

    /** Dil içindeki yol parçası. */
    abstract public function contentSlug(): string;

    /**
     * Sürüm geçmişi anlık görüntüsüne giren içerik alanları.
     *
     * @return list<string>
     */
    abstract public static function snapshotAttributes(): array;
}
