<?php

namespace App\Services\Dashboard;

use App\Models\User;

/**
 * Kullanıcı tercihi ile bileşen kayıt defterini birleştirir ve KULLANICIYA ÖZEL yerleşimi üretir.
 *
 * Kurallar: izni olmayan bileşen hiç yerleşime girmez; kayıtlı olmayan (silinmiş) anahtarlar atılır; tercihte hiç
 * anılmayan yeni bileşenler varsayılan sırasıyla sona eklenir; gizlenemez bileşenler tercihte gizli işaretlense
 * bile görünür kalır; genişlik yalnız bileşenin izinli değerlerinden biri olabilir.
 */
final class DashboardLayoutResolver
{
    public function __construct(private readonly DashboardPreferenceRepository $preferences) {}

    /**
     * @param  bool  $includeHidden  Düzenleme modu: gizli bileşenler de (gizli işaretiyle) döner.
     * @return list<WidgetPlacement>
     */
    public function resolve(User $user, bool $includeHidden = false): array
    {
        $definitions = array_filter(DashboardWidgetRegistry::all(), fn (WidgetDefinition $definition): bool => $this->permitted($user, $definition));
        $preference = $this->preferences->forUser($user);
        $layout = $preference === null ? [] : $preference->layout;

        $order = array_values(array_filter((array) ($layout['order'] ?? []), 'is_string'));
        $hidden = array_values(array_filter((array) ($layout['hidden'] ?? []), 'is_string'));
        $spans = (array) ($layout['spans'] ?? []);

        $keys = array_values(array_unique([
            ...array_filter($order, fn (string $key): bool => isset($definitions[$key])),
            ...array_keys($definitions),
        ]));

        $placements = [];

        foreach ($keys as $key) {
            $definition = $definitions[$key];
            $class = $definition->resolveClass();

            // Bileşeni henüz yazılmamış tanımlar yerleşime girmez (kayıt defteri de bunları zaten eler).
            if ($class === null) {
                continue;
            }

            $isHidden = $definition->hideable && in_array($key, $hidden, true);

            if ($isHidden && ! $includeHidden) {
                continue;
            }

            $span = (int) ($spans[$key] ?? $definition->defaultSpan);
            $span = in_array($span, $definition->allowedSpans, true) ? $span : $definition->defaultSpan;

            $placements[] = new WidgetPlacement($key, $class, $span, $isHidden, $definition->hideable);
        }

        return $placements;
    }

    /** Kullanıcının izinleri bileşeni göstermeye yetiyor mu? (İzin listesi boşsa bileşenin kendi kararı geçerlidir.) */
    private function permitted(User $user, WidgetDefinition $definition): bool
    {
        if ($definition->permissions === []) {
            return true;
        }

        foreach ($definition->permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }
}
