<?php

namespace App\Filament\Support;

use Filament\Resources\RelationManagers\RelationManager;

/**
 * Bir Resource'un ilişki yöneticilerini (kayıt sayfası sekmeleri) klasörden keşfeder. Böylece farklı alanlar
 * (lisans, destek, faturalama, izleme) aynı Resource dosyasını değiştirmeden kendi sekmelerini ekler:
 * `RelationManagers/` altına bir `RelationManager` alt sınıfı koymak yeterlidir.
 */
final class RelationManagerDiscovery
{
    /**
     * @param  string  $directory  İlişki yöneticilerinin klasörü
     * @param  string  $namespace  Klasörün ad alanı
     * @param  list<class-string<RelationManager>>  $first  Sekme sırasında başa alınacaklar
     * @param  list<class-string<RelationManager>>  $last  Sekme sırasında sona alınacaklar (ör. etkinlikler)
     * @return list<class-string<RelationManager>>
     */
    public static function discover(string $directory, string $namespace, array $first = [], array $last = []): array
    {
        $found = [];

        foreach (glob(rtrim($directory, '/').'/*RelationManager.php') ?: [] as $file) {
            $class = $namespace.'\\'.basename($file, '.php');

            if (is_subclass_of($class, RelationManager::class) && ! in_array($class, [...$first, ...$last], true)) {
                $found[] = $class;
            }
        }

        sort($found);

        return [...$first, ...$found, ...$last];
    }
}
