<?php

namespace App\Services\Comms\Transport;

/** SMS sağlayıcısının gönderim sonucu; `rawCode` sağlayıcı yanıt kodudur (sır içermez). */
final readonly class SmsResult
{
    private function __construct(
        public bool $accepted,
        public bool $permanent,
        public string $driver,
        public ?string $providerMessageId,
        public ?string $rawCode,
        public ?string $error,
    ) {}

    public static function accepted(string $driver, ?string $providerMessageId = null, ?string $rawCode = null): self
    {
        return new self(true, false, $driver, $providerMessageId, $rawCode, null);
    }

    public static function temporaryFailure(string $driver, string $error, ?string $rawCode = null): self
    {
        return new self(false, false, $driver, null, $rawCode, ErrorMessage::clean($error));
    }

    public static function permanentFailure(string $driver, string $error, ?string $rawCode = null): self
    {
        return new self(false, true, $driver, null, $rawCode, ErrorMessage::clean($error));
    }
}
