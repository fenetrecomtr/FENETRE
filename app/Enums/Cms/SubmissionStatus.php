<?php

namespace App\Enums\Cms;

/** Form kaydının işlenme durumu. */
enum SubmissionStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Replied = 'replied';
    case Spam = 'spam';
    case Archived = 'archived';

    public function label(): string
    {
        return __('cms.submission_status.'.$this->value);
    }
}
