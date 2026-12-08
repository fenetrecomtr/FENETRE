<?php

namespace App\Filament\Resources\Cms;

use Filament\Resources\Resource;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * İçerik (CMS) kaynaklarının ortak tabanı: "İçerik" menü grubu ve çok dilli etiketler.
 * Alt sınıf yalnızca etiket grubunu (`$labelGroup`) ve gerekirse etiket dosyasını (`$labelFile`) bildirir.
 */
abstract class CmsResource extends Resource
{
    /** Etiketlerin bulunduğu dil dosyası (varsayılan `cms_panel`; yönetim kaynakları `cms_manage` kullanır). */
    protected static string $labelFile = 'cms_panel';

    /** `{dosya}.{grup}.model` ve `{dosya}.{grup}.plural` anahtarlarının grubu. */
    protected static string $labelGroup;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.content');
    }

    public static function getModelLabel(): string
    {
        return __(static::$labelFile.'.'.static::$labelGroup.'.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __(static::$labelFile.'.'.static::$labelGroup.'.plural');
    }

    public static function getNavigationLabel(): string
    {
        return static::getPluralModelLabel();
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record === null ? null : static::recordTitle($record);
    }

    /** Kaydın başlıkta görünen adı. */
    abstract protected static function recordTitle(Model $record): string;
}
