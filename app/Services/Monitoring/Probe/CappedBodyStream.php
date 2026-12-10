<?php

namespace App\Services\Monitoring\Probe;

use GuzzleHttp\Psr7\StreamDecoratorTrait;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * Yanıt gövdesini en çok `$limit` bayt saklayan akış: fazlası sessizce atılır ve `truncated()` işaretlenir.
 *
 * Denetim yalnız anahtar sözcük için gövdenin başına bakar; böylece cURL işleyicisi (IP sabitlemeyi
 * mümkün kılan tek işleyici) kullanılırken bile bellek sınırlı kalır. İndirme süresi istek zaman aşımıyla sınırlıdır.
 */
final class CappedBodyStream implements StreamInterface
{
    use StreamDecoratorTrait;

    private bool $truncated = false;

    private int $stored = 0;

    private StreamInterface $stream;

    public function __construct(private readonly int $limit)
    {
        $buffer = fopen('php://temp', 'w+');

        if ($buffer === false) {
            throw new RuntimeException('Yanıt gövdesi için geçici bellek akışı açılamadı.');
        }

        $this->stream = Utils::streamFor($buffer);
    }

    public function write(string $string): int
    {
        $length = strlen($string);
        $room = max(0, $this->limit - $this->stored);

        if ($length > $room) {
            $this->truncated = true;
            $string = substr($string, 0, $room);
        }

        if ($string !== '') {
            $this->stream->write($string);
            $this->stored += strlen($string);
        }

        // cURL, yazılan bayt sayısı gelen sayıdan azsa aktarımı keser; bu yüzden gelen uzunluk bildirilir.
        return $length;
    }

    /** Gövde sınırı aşıldı mı (fazlası atıldı)? */
    public function truncated(): bool
    {
        return $this->truncated;
    }
}
