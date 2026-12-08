<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;

/** E-posta yapılandırma tamlığı. Gönderim denemesi YAPILMAZ (alıcıya istenmeyen ileti gitmesin). */
final class MailCheck implements HealthCheck
{
    /** İleti teslim etmeyen sürücüler: canlıda bu sürücüyle çalışmak yapılandırma hatasıdır. */
    private const NON_DELIVERING = ['log', 'array'];

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Mail;
    }

    public function run(): HealthResult
    {
        $mailer = (string) config('mail.default');
        $transport = (string) config("mail.mailers.{$mailer}.transport", $mailer);

        if ((string) config('mail.from.address') === '') {
            return HealthResult::critical('from_missing', ['mailer' => $mailer]);
        }

        if (in_array($transport, self::NON_DELIVERING, true)) {
            return app()->isProduction()
                ? HealthResult::critical('not_delivering', ['mailer' => $mailer])
                : HealthResult::ok('not_delivering_local', ['mailer' => $mailer]);
        }

        if ($transport === 'smtp' && (config("mail.mailers.{$mailer}.host") === null || config("mail.mailers.{$mailer}.host") === '')) {
            return HealthResult::critical('smtp_host_missing', ['mailer' => $mailer]);
        }

        return HealthResult::ok('ok', ['mailer' => $mailer]);
    }
}
