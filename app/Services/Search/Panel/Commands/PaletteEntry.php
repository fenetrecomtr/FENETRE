<?php

namespace App\Services\Search\Panel\Commands;

use App\Services\Search\SearchTextFolder;
use Filament\Support\Icons\Heroicon;

/**
 * Komut paletinde listelenen statik giriş (eylem, gezinme sayfası ya da ayar sayfası). Bir `url` açar ya da
 * paletin tanıdığı bir `command` adını çalıştırır; ikisi birden olmaz.
 */
final readonly class PaletteEntry
{
    /** Eşleştirmede kullanılan katlanmış metin (etiket + anahtar sözcükler). */
    public string $haystack;

    /**
     * @param  string  $id  Kararlı kimlik (palet seçimi bununla yapılır; istemci URL göndermez).
     * @param  ?string  $url  Açılacak panel adresi.
     * @param  ?string  $command  Paletin çalıştırdığı komut adı (`shortcuts`, `notifications-read`).
     * @param  ?string  $group  Gezinmede menü grubunun adı (ipucu olarak gösterilir).
     */
    public function __construct(
        public string $id,
        public string $label,
        public Heroicon $icon,
        public ?string $url = null,
        public ?string $command = null,
        public string $keywords = '',
        public ?string $group = null,
    ) {
        $this->haystack = SearchTextFolder::fold($label.' '.$keywords);
    }
}
