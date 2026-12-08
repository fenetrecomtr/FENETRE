<?php

namespace App\Services\Comms\Transport;

/**
 * E-posta taşıyıcısının sonucu. Hata geçici ise iş yeniden denenir; kalıcı ise (örn. geçersiz alıcı) mesaj başarısız sayılır.
 * `failedDrivers`, yedek sürücüye geçildiyse önce denenip başarısız olan sürücülerdir.
 */
final readonly class TransportResult
{
    /** @param  list<string>  $failedDrivers */
    private function __construct(
        public bool $accepted,
        public bool $permanent,
        public string $driver,
        public ?string $providerMessageId,
        public ?string $error,
        public array $failedDrivers = [],
    ) {}

    public static function accepted(string $driver, ?string $providerMessageId = null): self
    {
        return new self(true, false, $driver, $providerMessageId, null);
    }

    public static function temporaryFailure(string $driver, string $error): self
    {
        return new self(false, false, $driver, null, ErrorMessage::clean($error));
    }

    public static function permanentFailure(string $driver, string $error): self
    {
        return new self(false, true, $driver, null, ErrorMessage::clean($error));
    }

    /**
     * Aynı sonucu, önce başarısız olan sürücülerin adıyla işaretler.
     *
     * @param  list<string>  $failedDrivers
     */
    public function afterFailover(array $failedDrivers): self
    {
        return new self($this->accepted, $this->permanent, $this->driver, $this->providerMessageId, $this->error, $failedDrivers);
    }

    public function failedOver(): bool
    {
        return $this->failedDrivers !== [];
    }
}
