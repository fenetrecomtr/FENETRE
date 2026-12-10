<?php

namespace App\Console\Commands\Ops;

use App\Support\Ops\Guide\OperatorGuide;
use Illuminate\Console\Command;

/**
 * Operatör kurulum rehberini terminale ya da bir dosyaya yazar.
 *
 * Aynı içerik panelde "Kurulum Rehberi" sayfasında görünür; kopya dosyası `--output` ile üretilir (boş satırlar yalnız dosyada korunur);
 * yönetim klasöründeki `blueprints/operator-rehberi.md` bu çıktıdır. Hiçbir ortam değeri okunmaz ya da yazılmaz.
 */
class GuideCommand extends Command
{
    protected $signature = 'ops:guide
        {--format=markdown : Çıktı biçimi: markdown veya text}
        {--locale= : Rehberin dili (varsayılan uygulama dili)}
        {--output= : Çıktının yazılacağı dosya (boşsa ekrana yazar)}';

    protected $description = 'Operatör kurulum rehberini yazdırır (ortam anahtarları, adresler, doğrulama komutları, kontrol listesi)';

    public function handle(OperatorGuide $guide): int
    {
        $locale = (string) $this->option('locale');
        $format = (string) $this->option('format');

        if ($locale !== '' && ! array_key_exists($locale, (array) config('locales.supported'))) {
            $this->components->error(__('ops_guide.command.invalid_locale', ['locale' => $locale]));

            return self::INVALID;
        }

        if (! in_array($format, ['markdown', 'text'], true)) {
            $this->components->error(__('ops_guide.command.invalid_format', ['format' => $format]));

            return self::INVALID;
        }

        if ($locale !== '') {
            app()->setLocale($locale);
        }

        $markdown = $guide->markdown();
        $output = (string) $this->option('output');

        if ($output === '') {
            $this->line($format === 'text' ? $this->plain($markdown) : $markdown);

            return self::SUCCESS;
        }

        if (@file_put_contents($output, $format === 'text' ? $this->plain($markdown) : $markdown) === false) {
            $this->components->error(__('ops_guide.command.unwritable', ['path' => $output]));

            return self::FAILURE;
        }

        $this->components->info(__('ops_guide.command.written', ['path' => $output]));

        return self::SUCCESS;
    }

    /** Markdown işaretlerini terminal okuması için sadeleştirir. */
    private function plain(string $markdown): string
    {
        return (string) preg_replace(['/^#{1,6}\s*/m', '/`/'], '', $markdown);
    }
}
