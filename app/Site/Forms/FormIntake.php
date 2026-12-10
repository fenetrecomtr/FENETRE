<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;
use App\Enums\Cms\SubmissionStatus;
use App\Models\Cms\FormSubmission;
use App\Services\Comms\Sms\PhoneNormalizer;
use App\Settings\GeneralSettings;
use App\Site\Routing\PathNormalizer;
use App\Site\Settings\SiteSettings;
use Illuminate\Http\Request;
use Throwable;

/**
 * Doğrulanmış form gönderimini kaydeder: kişisel alanlar şifreli saklanır, IP yalnız HMAC özeti olarak tutulur,
 * rıza metni sürümü ve zamanı kaydedilir. Spam puanı yüksek gönderim "spam" durumunda saklanır ve bildirilmez.
 * Bildirim hatası kaydı bozmaz (gönderen kişi mesajının alındığını görür).
 */
final class FormIntake
{
    /** Bu puan ve üzeri gönderim spam sayılır. */
    private const SPAM_THRESHOLD = 60;

    /** Metindeki her bağlantının spam puanına katkısı. */
    private const LINK_WEIGHT = 30;

    public function __construct(
        private readonly FormSubmissionNotifier $notifier,
        private readonly SiteSettings $settings,
        private readonly GeneralSettings $general,
    ) {}

    /**
     * @param  array<string, mixed>  $input  Doğrulanmış alanlar.
     */
    public function record(FormKey $form, array $input, string $locale, Request $request): FormSubmission
    {
        $score = $this->spamScore($input);
        $isSpam = $score >= self::SPAM_THRESHOLD;
        $phone = filled($input['phone'] ?? null) ? PhoneNormalizer::make()->toE164((string) $input['phone']) : null;

        $submission = new FormSubmission([
            'form_key' => $form,
            'locale' => $locale,
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $phone,
            'company' => $input['company'] ?? null,
            'subject' => $input['subject'] ?? null,
            'message' => $input['message'],
            'payload' => ['source_path' => PathNormalizer::normalize((string) ($input['return_to'] ?? ''))],
            'consent_version' => $this->consentVersion($request),
            'consented_at' => now(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
            'spam_score' => min(100, $score),
            'status' => $isSpam ? SubmissionStatus::Spam : SubmissionStatus::New,
        ]);
        $submission->rememberIp((string) $request->ip());
        $submission->save();

        if (! $isSpam) {
            $this->notify($submission);
        }

        return $submission;
    }

    /** @param  array<string, mixed>  $input */
    private function spamScore(array $input): int
    {
        $text = implode(' ', array_filter([$input['name'] ?? null, $input['company'] ?? null, $input['subject'] ?? null, $input['message'] ?? null]));

        return self::LINK_WEIGHT * (int) preg_match_all('#https?://|www\.#i', $text);
    }

    /** Onaylanan rıza metni sürümü (formdaki gizli alandan; yoksa ilk sürüm). */
    private function consentVersion(Request $request): string
    {
        $version = trim((string) $request->input('consent_version', ''));

        return preg_match('/^[A-Za-z0-9._-]{1,20}$/', $version) === 1 ? $version : FormPresenter::DEFAULT_CONSENT_VERSION;
    }

    private function notify(FormSubmission $submission): void
    {
        $recipients = array_values(array_filter($this->settings->contact_recipients ?: [$this->general->support_email]));

        try {
            $this->notifier->notify($submission, $recipients);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
