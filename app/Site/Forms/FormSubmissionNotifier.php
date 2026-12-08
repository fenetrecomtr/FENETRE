<?php

namespace App\Site\Forms;

use App\Models\Cms\FormSubmission;
use Illuminate\Container\Attributes\Bind;

/**
 * Yeni form kaydını ilgililere bildirir. Varsayılan uygulama e-posta + panel bildirimidir
 * (`MailFormSubmissionNotifier`); başka kanal gerekirse bu sözleşmenin yeni uygulaması bağlanır.
 * Bildirim hatası form akışını bozmaz (`FormIntake` yakalar).
 */
#[Bind(MailFormSubmissionNotifier::class)]
interface FormSubmissionNotifier
{
    /** @param  list<string>  $recipients  Alıcı e-postaları (ayardan; boşsa destek adresi). */
    public function notify(FormSubmission $submission, array $recipients): void;
}
