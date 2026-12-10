<?php

namespace App\Support\Panel;

use App\Support\Pwa\Color;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Panelin varsayılan avatar sağlayıcısı: baş harflerden satır içi SVG üretir.
 *
 * Harici bir avatar servisi kullanılmaz; yönetici adları üçüncü tarafa gitmez ve içerik güvenlik
 * politikasında ek köken gerekmez (`data:` görsel kaynağı zaten tanımlıdır). Çıktı yalnız metin
 * içermeyen geometri ve kaçırılmış baş harflerden oluşur.
 */
final class InitialsAvatarProvider implements AvatarProvider
{
    /** Gösterilecek en çok baş harf sayısı. */
    private const MAX_INITIALS = 2;

    public function get(Model|Authenticatable $record): string
    {
        $initials = $this->initials((string) Filament::getNameForDefaultAvatar($record));

        // Renkler panel paletinden türer: zemin birincil tonun 600'ü, metin zemine göre okunur siyah/beyaz.
        $background = BlackPalette::shades()[600];
        $foreground = Color::contrastingText($background);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="'.$background.'"/>'
            .'<text x="32" y="32" fill="'.$foreground.'" font-family="system-ui, sans-serif" font-size="26" '
            .'font-weight="600" text-anchor="middle" dominant-baseline="central">'.e($initials).'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** Addaki sözcüklerin baş harfleri; baştaki noktalama atlanır, büyük harfe çevrilir. */
    private function initials(string $name): string
    {
        $letters = [];

        foreach (preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $word = preg_replace('/^[^\p{L}\p{N}]+/u', '', $word) ?? '';

            if ($word !== '') {
                $letters[] = mb_strtoupper(mb_substr($word, 0, 1));
            }
        }

        return implode('', array_slice($letters, 0, self::MAX_INITIALS));
    }
}
