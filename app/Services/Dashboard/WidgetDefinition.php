<?php

namespace App\Services\Dashboard;

use App\Auth\Permission;

/**
 * Kontrol Paneli bileşeninin kayıt defteri girdisi. Kullanıcı tercihi yalnız `key` ile anılır; sınıf adı kodda kalır.
 */
final readonly class WidgetDefinition
{
    /**
     * @param  list<string>  $classes  Aday sınıf adları; ilk var olan kullanılır (bileşen yeniden adlandırmalarına dayanıklı).
     * @param  list<Permission>  $permissions  En az biri gerekir; boşsa bileşenin kendi `canView()` kararı geçerlidir.
     * @param  list<int>  $allowedSpans  Kullanıcının seçebileceği sütun genişlikleri (12 sütunlu ızgara).
     */
    public function __construct(
        public string $key,
        public array $classes,
        public array $permissions,
        public int $defaultOrder,
        public int $defaultSpan = 12,
        public array $allowedSpans = [4, 6, 8, 12],
        public bool $hideable = true,
    ) {}

    /** @return class-string|null Henüz yazılmamış bileşenler için null. */
    public function resolveClass(): ?string
    {
        foreach ($this->classes as $class) {
            if (class_exists($class)) {
                return $class;
            }
        }

        return null;
    }
}
