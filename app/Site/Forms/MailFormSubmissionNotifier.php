<?php

namespace App\Site\Forms;

use App\Auth\Permission;
use App\Models\Cms\FormSubmission;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Mail;

/**
 * Yeni form kaydını (1) ayardaki alıcılara e-postayla, (2) formları görüntüleyebilen etkin yöneticilere panel
 * bildirimiyle iletir. E-posta kuyruktan, Comms alanındaki posta kanalı (`comms.mail.mailer`) ile gider;
 * posta kanalı yapılandırılmamışsa panel bildirimi yine de ulaşır. Panel bildirimi kişisel veri taşımaz.
 */
final class MailFormSubmissionNotifier implements FormSubmissionNotifier
{
    public function notify(FormSubmission $submission, array $recipients): void
    {
        $this->panel($submission);

        if ($recipients !== []) {
            Mail::mailer(config('comms.mail.mailer') ?: null)->to($recipients)->send(new FormSubmittedMail($submission));
        }
    }

    private function panel(FormSubmission $submission): void
    {
        $users = User::query()->where('is_active', true)->get()
            ->filter(static fn (User $user): bool => $user->hasPermission(Permission::CmsFormsView));

        foreach ($users as $user) {
            Notification::make()
                ->info()
                ->title(__('site_ops.panel.title', ['form' => $submission->form_key->label()]))
                ->body(__('site_ops.panel.body', ['reference' => $submission->public_id]))
                ->sendToDatabase($user);
        }
    }
}
