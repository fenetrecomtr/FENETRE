<?php

namespace App\Support\Panel;

use App\Settings\GeneralSettings;
use Illuminate\Database\QueryException;
use Spatie\LaravelSettings\Exceptions\MissingSettings;

/** Marka adı tek kaynaktan gelir: genel ayarlardaki site adı; ayar tablosu henüz yoksa (kurulum öncesi) uygulama adı. */
final class Brand
{
    public static function name(): string
    {
        try {
            return app(GeneralSettings::class)->site_name;
        } catch (QueryException|MissingSettings) {
            return config('app.name');
        }
    }
}
