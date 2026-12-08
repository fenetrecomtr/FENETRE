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
 * (ya da `comms.mail.mailer`) gelir. SMTP sunucu hataları 5xx ise kalıcı, aksi halde geçici sayılır.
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
        } catch (TransportExceptionInterface $exception) {
            return $this->isPermanent($exception)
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

    /** SMTP 5xx yanıtı kalıcı reddir (örn. var olmayan posta kutusu). */
    private function isPermanent(Throwable $exception): bool
    {
        return preg_match('/\b5\d\d\b/', $exception->getMessage()) === 1;
    }
}
