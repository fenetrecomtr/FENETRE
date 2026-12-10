<?php

namespace App\Services\Ops\Backup;

/**
 * Yedek dosyası şifreleme (dosya -> dosya, akışlı). libsodium `secretstream` (XChaCha20-Poly1305) kullanılır:
 * her parça ayrıca doğrulanır, sıra değişimi/kırpma/bozulma çözmede hata verir. Büyük dosyalar belleğe alınmaz.
 *
 * Biçim: "BKE1" (4 bayt) + akış başlığı (24 bayt) + [uzunluk (4 bayt, big-endian) + şifreli parça]... ;
 * son parça FINAL etiketlidir (eksikse dosya kırpılmıştır).
 */
final class BackupCipher
{
    private const MAGIC = 'BKE1';

    private const CHUNK_BYTES = 1_048_576;

    public function encrypt(string $source, string $destination, string $key): void
    {
        $input = $this->open($source, 'rb');
        $output = $this->open($destination, 'wb');

        try {
            [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
            $this->write($output, self::MAGIC.$header);

            do {
                $chunk = (string) fread($input, self::CHUNK_BYTES);
                $final = feof($input);
                $tag = $final ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $tag);
                $this->write($output, pack('N', strlen($cipher)).$cipher);
            } while (! $final);
        } finally {
            fclose($input);
            fclose($output);
            sodium_memzero($key);
        }
    }

    public function decrypt(string $source, string $destination, string $key): void
    {
        $input = $this->open($source, 'rb');
        $output = $this->open($destination, 'wb');

        try {
            if (fread($input, 4) !== self::MAGIC) {
                throw BackupException::because('not_encrypted_backup');
            }

            $header = (string) fread($input, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);

            if (strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
                throw BackupException::because('decrypt_failed');
            }

            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
            $finished = false;

            while (! $finished) {
                $length = fread($input, 4);

                if ($length === false || strlen($length) !== 4) {
                    throw BackupException::because('decrypt_failed');
                }

                $unpacked = unpack('N', $length);

                if ($unpacked === false) {
                    throw BackupException::because('decrypt_failed');
                }

                $size = $unpacked[1];

                // Bozuk uzunluk alanı bellek ayırmaya yol açamaz: bir parça en az etiket, en çok parça sınırı + etiket kadardır.
                if ($size < SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES || $size > self::CHUNK_BYTES + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES) {
                    throw BackupException::because('decrypt_failed');
                }

                $cipher = (string) fread($input, $size);
                $opened = strlen($cipher) === $size ? sodium_crypto_secretstream_xchacha20poly1305_pull($state, $cipher) : false;

                if ($opened === false) {
                    throw BackupException::because('decrypt_failed');
                }

                $this->write($output, $opened[0]);
                $finished = $opened[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
            }
        } finally {
            fclose($input);
            fclose($output);
            sodium_memzero($key);
        }
    }

    /** Dosya bu biçimde şifrelenmiş mi? (Başlık ayracına bakar.) */
    public function isEncrypted(string $path): bool
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $magic = fread($handle, 4);
        fclose($handle);

        return $magic === self::MAGIC;
    }

    /** @return resource */
    private function open(string $path, string $mode)
    {
        $handle = fopen($path, $mode);

        return $handle !== false ? $handle : throw BackupException::because('file_unreadable');
    }

    /** @param  resource  $handle */
    private function write($handle, string $bytes): void
    {
        if (fwrite($handle, $bytes) !== strlen($bytes)) {
            throw BackupException::because('disk_write_failed');
        }
    }
}
