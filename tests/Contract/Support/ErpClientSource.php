<?php

namespace Tests\Contract\Support;

/**
 * ERP lisans istemcisinin KAYNAK kodunu YALNIZCA OKUYARAK sözleşme alanlarını çıkarır (hiçbir ERP sınıfı yüklenmez).
 *
 * Çıkarılanlar: istemcinin hangi uca hangi alanları gönderdiği, her uçta cevaptan hangi alanları okuduğu, kabul ettiği
 * durum değerleri ve modül anahtarları. ERP dizini yoksa `available()` false döner ve ilgili testler atlanır.
 * Dizin `ERP_CLIENT_SOURCE` ortam değişkeninden gelir; yoksa projenin kardeş dizinlerinden (proje adının ilk etiketiyle
 * adlanan) otomatik bulunur — yol hiçbir yerde sabit yazılmaz.
 */
final class ErpClientSource
{
    private const CLIENT_FILE = 'modules/Core/app/Services/Licensing/HttpLicenseClient.php';

    private const VERIFIER_FILE = 'modules/Core/app/Services/Licensing/SignedAnswer.php';

    private const RESULT_ENUM = 'modules/Core/app/Enums/LicenseResult.php';

    private const MODULE_ENUM = 'modules/Core/app/Enums/ModuleKey.php';

    private static ?string $root = null;

    public static function available(): bool
    {
        return self::root() !== null && is_file(self::path(self::CLIENT_FILE)) && is_file(self::path(self::VERIFIER_FILE));
    }

    /**
     * İstemcinin uca gönderdiği alanlar (`key` ve `domain` her uçta vardır).
     *
     * @return list<string>
     */
    public static function sentFields(string $action): array
    {
        preg_match('/\$this->ask\(\''.preg_quote($action, '/').'\'(.*?)\);/s', self::client(), $call);
        preg_match_all('/[\[,]\s*\'(\w+)\'\s*=>/', $call[1] ?? '', $extra);

        return array_values(array_unique(['key', 'domain', ...$extra[1]]));
    }

    /**
     * İstemcinin uç için doğrulanmış cevap yükünden okuduğu alanlar (eylem yankısı, ortak bağ alanları dahil).
     *
     * @return list<string>
     */
    public static function readFields(string $action): array
    {
        $methods = self::methods(self::client());
        $owner = null;

        foreach ($methods as $name => $body) {
            if ($name !== 'ask' && str_contains($body, "ask('{$action}'")) {
                $owner = $name;
            }
        }

        $fields = self::dataFields($methods[$owner] ?? '');

        // Yardımcılar (`modules`, `date`...) `$data` dizisinden alan okur; ana yöntemin çağırdıkları dahil edilir.
        foreach ($methods as $name => $body) {
            if ($name !== $owner && $name !== 'ask' && str_contains($methods[$owner] ?? '', '$this->'.$name.'(')) {
                $fields = [...$fields, ...self::dataFields($body)];
            }
        }

        // Bağ alanları `SignedAnswer`'da, eylem yankısı `ask()` içinde denetlenir.
        $fields = [...$fields, ...self::dataFields(self::verifier())];

        if (ClientRules::bindsAction($action)) {
            $fields[] = 'action';
        }

        $fields = array_values(array_unique($fields));
        sort($fields);

        return $fields;
    }

    /**
     * İstemcinin tanıdığı durum değerleri (`pending` dahil).
     *
     * @return list<string>
     */
    public static function resultValues(): array
    {
        return self::enumValues(self::RESULT_ENUM);
    }

    /**
     * İstemcinin tanıdığı modül anahtarları (`core` dahil).
     *
     * @return list<string>
     */
    public static function moduleKeys(): array
    {
        return self::enumValues(self::MODULE_ENUM);
    }

    /**
     * İstemci kaynağındaki `skew: N` değerleri (özel saat toleransı olan uçlar).
     *
     * @return list<int>
     */
    public static function customSkews(): array
    {
        preg_match_all('/skew:\s*(\d+)/', self::client(), $matches);

        return array_map('intval', $matches[1]);
    }

    /** İstemcinin sabit sınırı (`private const NAME = 123;`). */
    public static function constant(string $name): int
    {
        preg_match('/const\s+'.preg_quote($name, '/').'\s*=\s*([\d_]+);/', self::client(), $match);

        return (int) str_replace('_', '', $match[1] ?? '0');
    }

    /**
     * İstemcinin uç adlarının tamamı (`ask('...')` çağrıları), sıralı.
     *
     * @return list<string>
     */
    public static function actions(): array
    {
        preg_match_all('/\$this->ask\(\'([a-z\/]+)\'/', self::client(), $matches);

        $actions = array_values(array_unique($matches[1]));
        sort($actions);

        return $actions;
    }

    /** @return list<string> */
    private static function dataFields(string $source): array
    {
        preg_match_all('/\$(?:data|verified)\[\'(\w+)\'\]/', $source, $matches);

        return $matches[1];
    }

    /** @return array<string, string> Yöntem adı => gövde metni. */
    private static function methods(string $source): array
    {
        $parts = preg_split('/\n    (?:public|private|protected)(?: static)? function (\w+)/', $source, -1, PREG_SPLIT_DELIM_CAPTURE);
        $methods = [];

        for ($i = 1; $i < count($parts); $i += 2) {
            $methods[$parts[$i]] = $parts[$i + 1] ?? '';
        }

        return $methods;
    }

    /** @return list<string> */
    private static function enumValues(string $file): array
    {
        preg_match_all('/case\s+\w+\s*=\s*\'(\w+)\'/', (string) file_get_contents(self::path($file)), $matches);

        return $matches[1];
    }

    private static function client(): string
    {
        return (string) file_get_contents(self::path(self::CLIENT_FILE));
    }

    private static function verifier(): string
    {
        return (string) file_get_contents(self::path(self::VERIFIER_FILE));
    }

    public static function path(string $relative): string
    {
        return self::root().'/'.$relative;
    }

    private static function root(): ?string
    {
        if (self::$root !== null) {
            return self::$root ?: null;
        }

        $configured = getenv('ERP_CLIENT_SOURCE') ?: null;
        $project = dirname(__DIR__, 3);
        $sibling = dirname($project).'/'.explode('.', basename($project))[0];

        foreach (array_filter([$configured, $sibling]) as $candidate) {
            if (is_dir($candidate) && realpath($candidate) !== realpath($project)) {
                return self::$root = $candidate;
            }
        }

        self::$root = '';

        return null;
    }
}
