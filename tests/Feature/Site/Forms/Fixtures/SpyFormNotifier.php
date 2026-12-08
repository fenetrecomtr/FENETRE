<?php

namespace Tests\Feature\Site\Forms\Fixtures;

use App\Models\Cms\FormSubmission;
use App\Site\Forms\FormSubmissionNotifier;

/** Form bildirimini kaydeden test bildiricisi: her çağrının alıcı listesini tutar. */
final class SpyFormNotifier implements FormSubmissionNotifier
{
    /** @var list<list<string>> */
    public array $sent = [];

    public function notify(FormSubmission $submission, array $recipients): void
    {
        $this->sent[] = $recipients;
    }
}
