<?php

namespace App\Site\Catalog;

/**
 * Modül anahtarı => dizin satırındaki Heroicon. Haritada olmayan (kuruluma özgü) modülün ikonu yoktur; dizin o satıra sıra
 * numarası basar. Baş harf damgası kullanılmaz: aynı harfle başlayan modüller (özellikle bazı dillerde) ayırt edilemezdi.
 */
final class ModuleIcons
{
    /** @var array<string, string> */
    private const ICONS = [
        'manufacturing' => 'cog-6-tooth',
        'production' => 'cog-6-tooth',
        'field_service' => 'wrench-screwdriver',
        'service_field' => 'wrench-screwdriver',
        'hr' => 'user-group',
        'accounting' => 'calculator',
        'automation' => 'bolt',
        'projects' => 'clipboard-document-list',
        'project' => 'clipboard-document-list',
        'kiosk' => 'computer-desktop',
        'communication_plus' => 'chat-bubble-left-right',
        'measurement_requests' => 'square-3-stack-3d',
        'tr_compliance' => 'shield-check',
    ];

    public static function for(string $key): ?string
    {
        return self::ICONS[$key] ?? null;
    }
}
