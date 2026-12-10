<?php

namespace App\Services\Comms\Drivers;

use App\Contracts\Comms\MailTransport;
use App\Services\Comms\Transport\DevOnlyDriverGuard;
use App\Services\Comms\Transport\ErrorMessage;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\SmtpFailure;
use App\Services\Comms\Transport\TransportResult;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * `config/mail.php` içindeki adlandırılmış bir mailer'ı (örn. ikinci bir SMTP hesabı) failover zincirine sokar.
 * Sürücü adı `mailer:<ad>` biçimindedir; böylece `COMMS_MAIL_TRANSPORTS=mailer:smtp,mailer:smtp_backup` gibi
 * çoklu SMTP yedekleme sırası yalnız yapılandırmayla kurulur. SMTP 5xx yanıtı kalıcı, diğer hatalar geçici sayılır.
 */
class NamedMailerTransport implements MailTransport
{
    public const PREFIX = 'mailer:';

    public function __construct(private readonly string $mailer) {}

    public function name(): string
    {
        return self::PREFIX.$this->mailer;
    }

    public function send(MailEnvelope $envelope): TransportResult
    {
        if (DevOnlyDriverGuard::mailerBlocked($this->mailer)) {
            return TransportResult::permanentFailure($this->name(), DevOnlyDriverGuard::reason($this->mailer));
        }

        try {
            $sent = Mail::mailer($this->mailer)->send(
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
            $error = ErrorMessage::clean($exception);

            return SmtpFailure::isPermanent($exception)
                ? TransportResult::permanentFailure($this->name(), $error)
                : TransportResult::temporaryFailure($this->name(), $error);
        } catch (Throwable $exception) {
            return TransportResult::temporaryFailure($this->name(), ErrorMessage::clean($exception));
        }

        return TransportResult::accepted($this->name(), $sent?->getMessageId());
    }
}
