<?php

namespace App\Console\Commands;

use App\Support\Lang\LangFiles;
use App\Support\Lang\Locales;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Yeni dil ekler: kaynak dilin anahtarlarıyla boş değerli lang/{kod} iskeletini oluşturur ve
 * config/locales.php içine kaydeder. Boş değerler "çevrilmemiş" sayılır; yedek dile düşer.
 */
class LangAdd extends Command
{
    protected $signature = 'lang:add
        {code : Dil kodu (örn. es, pt)}
        {--name= : Dilin kendi dilindeki adı (örn. Español); verilirse config/locales.php içine eklenir}
        {--region= : ISO 3166-1 bölge kodu (örn. ES); Open Graph yerel ayarını (es_ES) üretir, verilmezse sorulur}';

    protected $description = 'Kaynak dilin anahtarlarıyla yeni bir dil iskeleti oluşturur';

    public function handle(LangFiles $langFiles, Filesystem $filesystem): int
    {
        $code = strtolower((string) $this->argument('code'));

        if (! preg_match('/^[a-z]{2,3}$/', $code)) {
            $this->error(__('console.lang_add.invalid_code'));

            return self::FAILURE;
        }

        if (Locales::isSupported($code) || is_dir($langFiles->path($code))) {
            $this->error(__('console.lang_add.exists', ['code' => $code]));

            return self::FAILURE;
        }

        $name = $this->option('name');

        if (is_string($name) && ($name === '' || str_contains($name, "'") || str_contains($name, '\\'))) {
            $this->error(__('console.lang_add.invalid_name'));

            return self::FAILURE;
        }

        $region = $this->resolveRegion($code, $name);

        if ($region === false) {
            $this->error(__('console.lang_add.invalid_region'));

            return self::FAILURE;
        }

        $filesystem->ensureDirectoryExists($langFiles->path($code));

        foreach ($langFiles->groups(Locales::source()) as $group) {
            $skeleton = $this->skeleton(require $langFiles->path(Locales::source()."/{$group}.php"));
            $filesystem->put($langFiles->path("{$code}/{$group}.php"), "<?php\n\nreturn ".$this->export($skeleton).";\n");
        }

        $this->info(__('console.lang_add.created', ['code' => $code]));

        if (is_string($name)) {
            if (! $this->register($filesystem, $code, $name, $region)) {
                $this->error(__('console.lang_add.config_malformed'));
                $this->line(__('console.lang_add.config_manual', ['entry' => "'{$code}' => '{$name}'"]));

                return self::FAILURE;
            }

            $this->info(__('console.lang_add.registered', ['entry' => "'{$code}' => '{$name}'", 'region' => $region]));
        } else {
            $this->line(__('console.lang_add.config_hint', ['entry' => "'{$code}' => 'Dil Adı'"]));
        }

        $this->line(__('console.lang_add.fill_hint'));

        return self::SUCCESS;
    }

    /**
     * Kaynak yapıyı korur, tüm metinleri boşaltır.
     *
     * @param  array<string, mixed>  $lines
     * @return array<string, mixed>
     */
    private function skeleton(array $lines): array
    {
        return array_map(
            fn (mixed $value): mixed => is_array($value) ? $this->skeleton($value) : '',
            $lines,
        );
    }

    /** @param  array<int|string, mixed>  $lines */
    private function export(array $lines, int $depth = 0): string
    {
        $indent = str_repeat('    ', $depth + 1);
        $output = "[\n";

        foreach ($lines as $key => $value) {
            $label = is_int($key) ? $key : "'".addcslashes($key, "'\\")."'";
            $output .= $indent.$label.' => '.(is_array($value) ? $this->export($value, $depth + 1) : "''").",\n";
        }

        return $output.str_repeat('    ', $depth).']';
    }

    /**
     * Bölge kodunu seçenekten alır; verilmemişse etkileşimli modda sorar (varsayılan: dil kodunun büyük hali).
     * Dil adı verilmediyse yapılandırmaya yazılmayacağı için null döner; biçim hatalıysa false.
     */
    private function resolveRegion(string $code, mixed $name): string|false|null
    {
        if (! is_string($name)) {
            return null;
        }

        $region = $this->option('region');

        if (! is_string($region) && $this->input->isInteractive()) {
            $region = $this->ask('Bölge kodu (ISO 3166-1, örn. ES)', strtoupper($code));
        }

        $region = strtoupper(is_string($region) && $region !== '' ? $region : $code);

        return preg_match('/^[A-Z]{2}$/', $region) === 1 ? $region : false;
    }

    /** Dili yapılandırmaya yazar; dosya beklenen kalıba uymuyorsa hiçbir şey yazmadan false döner. */
    private function register(Filesystem $filesystem, string $code, string $name, ?string $region): bool
    {
        $path = config_path('locales.php');

        $updated = preg_replace_callback(
            "/('supported' => \[\n)/",
            fn (array $match): string => $match[1]."        '{$code}' => '{$name}',\n",
            $filesystem->get($path),
            1,
            $supportedCount,
        );

        // Bölge kodu varsa 'regions' listesine de eklenir (liste yoksa Locales::region() dil kodundan türetir).
        $updated = $updated === null ? null : preg_replace_callback(
            "/('regions' => \[\n)/",
            fn (array $match): string => $match[1]."        '{$code}' => '{$region}',\n",
            $updated,
            1,
        );

        if ($updated === null || $supportedCount !== 1) {
            return false;
        }

        $filesystem->put($path, $updated);

        return true;
    }
}
