<?php

namespace App\Services\Comms\Dns;

/**
 * Tek DNS kontrolünün sonucu. `status`: `ok` (uygun), `warning` (var ama zayıf), `missing` (yok ya da hatalı).
 * `messageKey` `lang/*\/comms_channels.php` içindeki `dns.*` anahtarıdır; `host` bakılan DNS adıdır.
 */
final readonly class DnsCheckItem
{
    public const OK = 'ok';

    public const WARNING = 'warning';

    public const MISSING = 'missing';

    /** @param  array<string, string>  $replace */
    public function __construct(
        public string $check,
        public string $status,
        public string $host,
        public string $messageKey,
        public array $replace = [],
    ) {}

    public function message(): string
    {
        return __($this->messageKey, $this->replace);
    }

    public function passed(): bool
    {
        return $this->status === self::OK;
    }
}
