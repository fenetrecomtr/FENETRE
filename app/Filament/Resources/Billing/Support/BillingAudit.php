<?php

namespace App\Filament\Resources\Billing\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Yönetici panelinden yapılan kritik faturalama işlemlerinin denetim izi (`billing` günlüğü). Kayıt, işlemin
 * kim tarafından hangi kayda yapıldığını ve gerekçesini tutar; kart/anahtar gibi sırlar bu kayda hiç girmez.
 */
final class BillingAudit
{
    /**
     * @param  array<string, scalar|null>  $properties  Gerekçe, tutar, referans gibi sır içermeyen ayrıntılar
     */
    public static function record(Model $subject, string $event, array $properties = []): void
    {
        activity('billing')
            ->performedOn($subject)
            ->causedBy(auth()->user())
            ->event($event)
            ->withProperties($properties)
            ->log($event);
    }
}
