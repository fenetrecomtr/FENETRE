<?php

namespace App\Services\Comms\Panel;

use App\Enums\Comms\MessageChannel;
use App\Models\Comms\CommsTemplate;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Comms\MessageSender;
use App\Services\Comms\Recipient;
use App\Services\Comms\Sms\PhoneNormalizer;
use App\Services\Comms\SuppressionService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Şablonun test gönderimi: kullanıcının KENDİ adresine (e-posta) ya da izinli test numarasına (SMS) örnek verilerle gönderir.
 * Mesaj `is_test` işaretiyle gönderim günlüğüne düşer ve bastırma/ayar kurallarından normal mesaj gibi geçer.
 * Kötüye kullanımı önlemek için kullanıcı başına saatte sınırlıdır.
 */
class TemplateTestSender
{
    /** Kullanıcı başına saatlik test gönderim sınırı. */
    public const HOURLY_LIMIT = 5;

    public function __construct(
        private readonly MessageSender $sender,
        private readonly TemplatePreviewer $previewer,
        private readonly SuppressionService $suppressions,
    ) {}

    /**
     * @param  string|null  $phone  SMS şablonunda hedef telefon (e-postada kullanılmaz: alıcı her zaman kullanıcının e-postasıdır)
     * @return OutboundMessage|null Günlük kaydı; şablon pasifse null
     *
     * @throws ValidationException Sınır aşıldığında ya da telefon geçersizse
     */
    public function send(CommsTemplate $template, User $user, string $locale, ?string $phone = null): ?OutboundMessage
    {
        $key = 'comms-test-send:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::HOURLY_LIMIT)) {
            throw ValidationException::withMessages(['locale' => __('comms_panel.templates.test.rate_limited', ['count' => self::HOURLY_LIMIT])]);
        }

        $recipient = $this->recipient($template, $user, $locale, $phone);
        $address = $recipient->addressFor($template->channel);

        // Test gönderimi bastırma listesini aşamaz (üçüncü kişinin numarasına/adresine istenmeyen ileti gitmesin).
        if ($address !== null && $this->suppressions->isSuppressed($template->channel, $address, $template->event->spec()->category)) {
            throw ValidationException::withMessages([$template->channel === MessageChannel::Sms ? 'phone' : 'locale' => __('comms_panel.messages.resend.suppressed')]);
        }

        RateLimiter::hit($key, 3600);

        return $this->sender->send(
            $recipient,
            $template->event,
            $template->channel,
            $this->previewer->sampleData($template, $user),
            triggeredBy: $user->getKey(),
            isTest: true,
        );
    }

    /**
     * Test SMS'inin gidebileceği numaralar (E.164): `comms.sms.test_numbers`. Kullanıcı kaydında telefon olmadığından
     * "yalnız kendisi" kuralı, yöneticinin ortamda tanımladığı kendi/ekip test numaralarıyla sağlanır; boşsa SMS testi kapalıdır.
     *
     * @return list<string>
     */
    private function allowedPhones(): array
    {
        return array_values(array_filter(array_map(
            fn (string $number): ?string => PhoneNormalizer::make()->toE164($number),
            array_map('trim', (array) config('comms.sms.test_numbers', [])),
        )));
    }

    private function recipient(CommsTemplate $template, User $user, string $locale, ?string $phone): Recipient
    {
        if ($template->channel === MessageChannel::Sms) {
            $e164 = filled($phone) ? PhoneNormalizer::make()->toE164((string) $phone) : null;

            if ($e164 === null) {
                throw ValidationException::withMessages(['phone' => __('comms_panel.templates.test.invalid_phone')]);
            }

            // Yabancı numaraya SMS (maliyet suistimali, taciz, SMS pumping) gitmesin: yalnız yapılandırmadaki izinli numaralar.
            if (! in_array($e164, $this->allowedPhones(), true)) {
                throw ValidationException::withMessages(['phone' => __('comms_security.test_sms.not_allowed')]);
            }

            return Recipient::raw(null, $locale, $user->name, $e164);
        }

        return Recipient::forUser($user)->withLocale($locale);
    }
}
