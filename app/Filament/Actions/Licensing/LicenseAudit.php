<?php

namespace App\Filament\Actions\Licensing;

use Illuminate\Database\Eloquent\Model;

/**
 * Lisans panelindeki kritik işlemlerin etkinlik günlüğüne tek yazım noktası (`licensing` günlüğü).
 * Ham lisans anahtarı, parola ve özel anahtar bilgisi özelliklere ASLA yazılmaz.
 */
final class LicenseAudit
{
    /**
     * @param  array<string, scalar|null>  $properties
     */
    public static function record(Model $subject, string $event, array $properties = []): void
    {
        $logger = activity('licensing')->performedOn($subject)->event($event);

        if (auth()->user() !== null) {
            $logger->causedBy(auth()->user());
        }

        $logger->withProperties($properties + ['ip' => request()->ip()])->log($event);
    }
}
