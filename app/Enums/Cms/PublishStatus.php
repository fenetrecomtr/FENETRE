<?php

namespace App\Enums\Cms;

/** Bir içeriğin dil başına yayın durumu: taslak -> zamanlanmış -> yayımlanmış -> arşivlenmiş. */
enum PublishStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Archived = 'archived';

    /** Arayüz dilinde durum adı. */
    public function label(): string
    {
        return __('cms.status.'.$this->value);
    }

    /** İçerik genel sitede erişilebilir durumda mı? */
    public function isLive(): bool
    {
        return $this === self::Published;
    }
}
