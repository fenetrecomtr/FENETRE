<?php

namespace App\Services\Ops\Deploy;

/** Üretim ortamı doğrulamasının tek satırı. Mesaj, `lang/*\/ops_deploy.php` altındaki `checks.{code}` anahtarından üretilir. */
final readonly class EnvCheckResult
{
    public const Ok = 'ok';

    public const Warn = 'warn';

    public const Fail = 'fail';

    /**
     * @param  string  $subject  Denetlenen ortam anahtarı ya da kavram (değer ASLA taşınmaz)
     * @param  string  $status  ok | warn | fail
     * @param  string  $code  Mesaj anahtarı
     * @param  array<string, scalar>  $params  Mesaj parametreleri (sır içermez)
     */
    public function __construct(
        public string $subject,
        public string $status,
        public string $code,
        public array $params = [],
    ) {}

    public function message(): string
    {
        return (string) __('ops_deploy.checks.'.$this->code, ['key' => $this->subject, ...$this->params]);
    }
}
