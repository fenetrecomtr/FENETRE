<?php

namespace App\Support\Activity;

use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\CauserResolver;

/**
 * Toplu veri dışa/içe aktarmalarının denetim izi (`security` günlüğü): kim, ne zaman, kaç satır ve hangi süzgeçlerle.
 * Kişisel veri YAZILMAZ: dosya içeriği, satır değerleri ve süzgeç DEĞERLERİ günlüğe girmez; yalnızca süzgeç adları girer.
 *
 * Kayıt, kuyruk işi bittiğinde yapılır (oturum yoktur); yapan kişi `Export`/`Import` kaydındaki kullanıcıdır.
 */
final class TransferAudit
{
    /** Dışa aktarma tamamlandı: `{ad}_exported` olayı (ör. `customers_exported`). */
    public static function exported(string $name, Export $export): void
    {
        self::record($name.'_exported', $export->user, [
            'rows' => (int) $export->total_rows,
            'rows_exported' => (int) $export->successful_rows,
            'rows_failed' => $export->getFailedRowsCount(),
            'filters' => self::filterNames($export->getOptions()),
        ]);
    }

    /** İçe aktarma tamamlandı: `{ad}_imported` olayı (ör. `customers_imported`). */
    public static function imported(string $name, Import $import): void
    {
        self::record($name.'_imported', $import->user, [
            'rows' => (int) $import->total_rows,
            'rows_imported' => (int) $import->successful_rows,
            'rows_failed' => $import->getFailedRowsCount(),
        ]);
    }

    /**
     * İçe aktarma satırı kaydedilirken müşteri vb. model günlüğünün "yapan"ı içe aktaran kullanıcı olsun
     * (kuyruk işinde oturum yoktur, aksi halde değişiklik "Sistem"e yazılırdı).
     */
    public static function asCauser(Import $import, callable $callback): mixed
    {
        $user = $import->user;

        return app(CauserResolver::class)->withCauser($user instanceof Model ? $user : null, $callback(...));
    }

    /**
     * Seçenek dizisinden yalnızca süzgeç ADLARI (değerleri değil).
     *
     * @param  array<string, mixed>  $options
     * @return list<string>
     */
    private static function filterNames(array $options): array
    {
        $filters = $options['filters'] ?? [];

        return is_array($filters) ? array_map('strval', array_keys($filters)) : [];
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private static function record(string $event, mixed $user, array $properties): void
    {
        $logger = activity('security')->event($event)->withProperties($properties + ['source' => 'queue']);

        if ($user instanceof Model) {
            $logger->causedBy($user);
        }

        $logger->log($event);
    }
}
