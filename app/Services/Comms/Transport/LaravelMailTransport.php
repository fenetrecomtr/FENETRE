<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\MailTransport;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;
use Throwable;

/**
 * Laravel mailer üzerinden gönderir: hangi taşıyıcının (SMTP, log, array ...) kullanılacağı `mail` yapılandırmasından
 * (ya da `comms.mail.mailer`) gelir. SMTP sunucu hataları 5xx yanıt koduyla gelirse kalıcı, aksi halde geçici sayılır.
 */
class LaravelMailTransport implements MailTransport
{
    public function name(): string
    {
        return 'laravel';
    }

    public function send(MailEnvelope $envelope): TransportResult
    {
        if (DevOnlyDriverGuard::mailerBlocked(config('comms.mail.mailer') ?: null)) {
            return TransportResult::permanentFailure($this->name(), DevOnlyDriverGuard::reason((string) (config('comms.mail.mailer') ?: config('mail.default'))));
        }

        try {
            $this->guardHost((string) (config('comms.mail.mailer') ?: config('mail.default')));

            $sent = Mail::mailer(config('comms.mail.mailer') ?: null)->send(
                ['html' => new HtmlString($envelope->html), 'text' => new HtmlString($envelope->text)],
                [],
                function (Message $message) use ($envelope): void {
                    $message->to($envelope->to)->subject($envelope->subject);

                    foreach ($envelope->headers as $name => $value) {
                        $message->getHeaders()->addTextHeader($name, $value);
                    }
                },
            );
        } catch (UnsafeMailHost $exception) {
            // Adres değişmeden düzelmez: kalıcı hata (yeniden deneme parolayı yine iç ağa götürürdü).
            return TransportResult::permanentFailure($this->name(), $exception->getMessage());
        } catch (TransportExceptionInterface $exception) {
            return SmtpFailure::isPermanent($exception)
                ? TransportResult::permanentFailure($this->name(), ErrorMessage::clean($exception))
                : TransportResult::temporaryFailure($this->name(), ErrorMessage::clean($exception));
        } catch (MimeException|InvalidArgumentException $exception) {
            // Geçersiz adres/başlık (örn. satır sonu içeren alıcı) yeniden denemeyle düzelmez.
            return TransportResult::permanentFailure($this->name(), ErrorMessage::clean($exception));
        } catch (Throwable $exception) {
            return TransportResult::temporaryFailure($this->name(), ErrorMessage::clean($exception));
        }

        return TransportResult::accepted($this->name(), $sent?->getMessageId());
    }

    /** SMTP taşıyıcısında sunucu adının çözüldüğü adresleri bağlantıdan önce denetler (SSRF/parola sızıntısı). */
    private function guardHost(string $mailer): void
    {
        if (config("mail.mailers.{$mailer}.transport") === 'smtp') {
            app(MailHostGuard::class)->assertPublic((string) config("mail.mailers.{$mailer}.host"));
        }
    }
}
