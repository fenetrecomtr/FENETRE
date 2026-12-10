<?php

namespace App\Services\Comms\Transport;

/**
 * SMS sürücülerinin hata iletisi: dil-nötr kod + parametreler olarak saklanır, panelde okuyanın diline çevrilir.
 *
 * Sürücü hatayı bir kez üretir ve kayda (`last_error`, olay ayrıntısı) yazılır; yazan sürecin (kuyruk, zamanlayıcı) dili
 * panele bakan yöneticinin dili olmayabilir. Bu yüzden kayda `sms.<neden> {"parametre":"değer"}` biçimi yazılır ve
 * `describe()` gösterim anında `comms.sms_failures.*` anahtarlarıyla çevirir. Tanınmayan metin (eski kayıtlar, başka
 * kaynaklar) olduğu gibi gösterilir. Ayrıntı alanı sunucu cevabı içerebileceğinden uzunluğu sınırlıdır.
 */
final class SmsFailure
{
    public const CONNECTION = 'connection';

    public const REJECTED = 'rejected';

    public const TEMPORARY = 'temporary';

    public const MISSING_SETTING = 'missing_setting';

    private const REASONS = [self::CONNECTION, self::REJECTED, self::TEMPORARY, self::MISSING_SETTING];

    private const PATTERN = '/^sms\.([a-z_]+) (\{.*\})$/u';

    private const MAX_DETAIL_LENGTH = 200;

    /**
     * @param  array<string, string>  $params  `provider`, `code`, `setting`, `detail` gibi çeviri parametreleri.
     */
    public static function encode(string $reason, array $params = []): string
    {
        $params = array_map(fn (string $value): string => mb_substr($value, 0, self::MAX_DETAIL_LENGTH), $params);

        return 'sms.'.$reason.' '.json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** Saklanan iletiyi (satır başına bir hata olabilir) verilen dilde okunur metne çevirir; tanınmayan satırlar aynen kalır. */
    public static function describe(?string $stored, ?string $locale = null): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }

        return collect(preg_split('/\R/u', $stored) ?: [])
            ->map(fn (string $line): string => self::describeLine($line, $locale))
            ->implode("\n");
    }

    private static function describeLine(string $line, ?string $locale): string
    {
        if (preg_match(self::PATTERN, $line, $match) !== 1 || ! in_array($match[1], self::REASONS, true)) {
            return $line;
        }

        $params = json_decode($match[2], true);

        if (! is_array($params)) {
            return $line;
        }

        if (isset($params['setting'])) {
            $params['setting'] = __('comms.sms_failures.settings.'.$params['setting'], [], $locale);
        }

        return __('comms.sms_failures.'.$match[1], $params, $locale);
    }
}
