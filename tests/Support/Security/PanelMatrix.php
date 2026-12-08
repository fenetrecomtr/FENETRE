<?php

namespace Tests\Support\Security;

use App\Models\User;
use Filament\Facades\Filament;
use Throwable;

/**
 * Oturumdaki kullanıcı için panelin gerçek yetki durumunu hesaplar (`ExpectedPanelMatrix` ile aynı biçim).
 * Hücre değerleri Filament'in kendi `can*` yeteneklerinden gelir; HTTP sorgusu gerekmez, bu yüzden hızlıdır.
 */
final class PanelMatrix
{
    /** Kaynak hücresindeki yeteneklerin sırası (`ExpectedPanelMatrix` ile aynı). */
    private const RESOURCE_ABILITIES = ['canViewAny', 'canCreate', 'canEdit', 'canDelete', 'canView', 'canForceDelete', 'canRestore'];

    /** @return array<class-string, string> */
    public static function resources(): array
    {
        $cells = [];

        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $model = $resource::getModel();
            $record = new $model;
            $cell = '';

            foreach (self::RESOURCE_ABILITIES as $ability) {
                $cell .= self::evaluate(fn (): bool => in_array($ability, ['canViewAny', 'canCreate'], true) ? $resource::$ability() : $resource::$ability($record));
            }

            $cells[$resource] = $cell;
        }

        return $cells;
    }

    /** @return array<class-string, string> */
    public static function pages(): array
    {
        $cells = [];

        foreach (Filament::getPanel('admin')->getPages() as $page) {
            $cells[$page] = self::evaluate(fn (): bool => $page::canAccess());
        }

        return $cells;
    }

    /** İlk `owner`'dan başka kullanıcıyla oturum açtırmak için kısayol. */
    public static function actingAs(User $user): void
    {
        auth()->setUser($user);
        Filament::auth()->setUser($user);
    }

    /** @param callable(): bool $check */
    private static function evaluate(callable $check): string
    {
        try {
            return $check() ? '1' : '0';
        } catch (Throwable) {
            return 'E';
        }
    }
}
