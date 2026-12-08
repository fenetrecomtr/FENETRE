<?php

namespace App\Console\Commands\Ops;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\View;

/**
 * Nginx'in uygulama çalışmadığında (502/503/504) sunduğu statik hata sayfasını üretir: `public/errors/503.html`.
 * Metinler `lang/*\/ops_errors.php` dosyalarından gelir; sayfa tüm desteklenen dilleri taşır ve uygulamadan bağımsızdır:
 * yalnız `public/errors/errors.css`, `public/errors/errors.js` ve Geist yazı tipi dosyalarına dayanır. Dağıtım betiği yeni
 * sürüm dizininde çalıştırır, böylece sayfa her sürümle birlikte güncellenir ve kaynak dosyalarda tutulmaz.
 */
class ErrorsBuild extends Command
{
    protected $signature = 'ops:errors:build {--path= : Çıktı dizini (varsayılan public/errors)}';

    protected $description = 'Nginx için statik hata sayfasını (503) tüm desteklenen dillerle üretir';

    public function handle(): int
    {
        $directory = (string) ($this->option('path') ?: public_path('errors'));

        if (! is_dir($directory) && ! mkdir($directory, 0o755, true) && ! is_dir($directory)) {
            $this->components->error(__('ops_deploy.errors.directory_failed'));

            return self::FAILURE;
        }

        $original = app()->getLocale();
        $locales = array_keys((array) config('locales.supported'));

        $titles = collect($locales)->map(function (string $locale): string {
            app()->setLocale($locale);

            return __('ops_errors.503.title');
        })->implode(' / ');

        $html = View::make('errors.static', ['locales' => $locales, 'titles' => $titles])->render();
        app()->setLocale($original);

        // Atomik yazım: Nginx yarım dosya görmez.
        $target = $directory.'/503.html';
        $temporary = $target.'.tmp';
        file_put_contents($temporary, $html);
        rename($temporary, $target);

        $this->components->info(__('ops_deploy.errors.built', ['count' => count($locales)]));

        return self::SUCCESS;
    }
}
