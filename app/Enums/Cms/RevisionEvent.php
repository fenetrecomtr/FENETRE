<?php

namespace App\Enums\Cms;

/** Sürüm geçmişi satırının doğuran olay. */
enum RevisionEvent: string
{
    case Saved = 'saved';
    case Published = 'published';
    case Scheduled = 'scheduled';
    case Unpublished = 'unpublished';
    case Restored = 'restored';

    public function label(): string
    {
        return __('cms.revision_events.'.$this->value);
    }
}
