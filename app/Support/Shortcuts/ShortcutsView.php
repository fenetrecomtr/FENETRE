<?php

namespace App\Support\Shortcuts;

use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;

/** Panelin BODY_END kancası için kısayol görünümünü hazırlar. */
final class ShortcutsView
{
    /** Giriş yapılmamışsa (örn. oturum açma sayfası) hiçbir şey basılmaz. */
    public static function render(): View|HtmlString
    {
        if (auth()->guest()) {
            return new HtmlString('');
        }

        // Liste (ve içindeki yetki denetimleri) istek başına bir kez hesaplanır.
        $shortcuts = ShortcutRegistry::all();

        return view('panel.shortcuts', [
            'payload' => ShortcutRegistry::payload($shortcuts),
            'groups' => ShortcutRegistry::grouped($shortcuts),
        ]);
    }
}
