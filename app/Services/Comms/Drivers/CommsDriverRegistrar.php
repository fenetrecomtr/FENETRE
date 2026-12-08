<?php

namespace App\Services\Comms\Drivers;

use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Comms\Transport\SmsGatewayManager;

/**
 * Bu katmandaki sürücüleri yöneticilere kaydeder. `CommsServiceProvider` iki yönetici oluşturulurken tek satırla çağırır:
 * `CommsDriverRegistrar::mail($manager)` ve `CommsDriverRegistrar::sms($manager)`.
 */
final class CommsDriverRegistrar
{
    /** `config/mail.php` içindeki her mailer `mailer:<ad>` adıyla yedek zincirine alınabilir hale gelir. */
    public static function mail(MailTransportManager $manager): void
    {
        foreach (array_keys((array) config('mail.mailers', [])) as $mailer) {
            $manager->register(NamedMailerTransport::PREFIX.$mailer, fn () => new NamedMailerTransport((string) $mailer));
        }
    }

    public static function sms(SmsGatewayManager $manager): void
    {
        $manager->register('netgsm', fn () => NetgsmGateway::fromConfig());
        $manager->register('twilio', fn () => TwilioGateway::fromConfig());
    }
}
