<?php

namespace App\Support\Ops\Logging;

use App\Support\Ops\ExceptionContextSanitizer;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Throwable;

/**
 * Günlük kaydındaki gizli verileri maskeler.
 *
 * Bağlam (`context`) ve ek veri (`extra`) içinde adı gizli anahtar sözcüklerinden birini içeren her değer
 * (iç içe diziler dahil) maskelenir; mesajlardaki ve metin değerlerdeki belirteç, `anahtar=değer` sırları, adres içi parola ve
 * lisans anahtarları da `ExceptionContextSanitizer` ile gizlenir.
 * Anahtar sözcükleri ve maske metni `config/ops.php` içinden gelir.
 */
final class SensitiveDataProcessor implements ProcessorInterface
{
    /**
     * @param  list<string>  $maskedKeys  Küçük harfli anahtar sözcükleri (kısmi eşleşme)
     */
    public function __construct(private readonly array $maskedKeys, private readonly string $mask) {}

    /** Yapılandırmadan oluşturur. */
    public static function fromConfig(): self
    {
        return new self(
            array_values(array_map('strtolower', (array) config('ops.logging.masked_keys'))),
            (string) config('ops.logging.mask'),
        );
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->maskString($record->message),
            context: $this->maskArray($record->context),
            extra: $this->maskArray($record->extra),
        );
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function maskArray(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $values[$key] = $this->mask;
            } elseif ($value instanceof Throwable) {
                $values[$key] = $this->maskThrowable($value);
            } elseif (is_array($value)) {
                $values[$key] = $this->maskArray($value);
            } elseif (is_string($value)) {
                $values[$key] = $this->maskString($value);
            }
        }

        return $values;
    }

    /**
     * Bağlamdaki istisna nesnesi biçimleyiciye ham gider ve iletisi/izi gizli değer taşıyabilir (bağlantı dizgisi,
     * Authorization başlığı): maskelenmiş, düz bir diziye çevrilir (önceki istisna zinciri dahil).
     *
     * @return array<string, mixed>
     */
    private function maskThrowable(Throwable $exception): array
    {
        return [
            'class' => $exception::class,
            'code' => $exception->getCode(),
            'message' => $this->maskString($exception->getMessage()),
            'location' => $exception->getFile().':'.$exception->getLine(),
            'trace' => $this->maskString($exception->getTraceAsString()),
            'previous' => $exception->getPrevious() === null ? null : $this->maskThrowable($exception->getPrevious()),
        ];
    }

    private function maskString(string $value): string
    {
        return ExceptionContextSanitizer::sanitize($value, $this->mask);
    }

    private function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);

        foreach ($this->maskedKeys as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
