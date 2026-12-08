<?php

use App\Enums\Comms\NotificationEvent;
use Illuminate\Support\Facades\File;

/**
 * Bildirim kataloğundaki her olayın uygulama kodunda en az bir tetikleyicisi olmalıdır. Katalog tanımı, fabrikalar ve
 * testler tetikleyici sayılmaz; kod ya olayı doğrudan (`NotificationEvent::X`) ya da `NotificationEvent::from('x')` ile kullanır.
 */
function integrationAppSource(): string
{
    return collect(File::allFiles(app_path()))
        ->reject(fn (SplFileInfo $file): bool => $file->getPathname() === app_path('Enums/Comms/NotificationEvent.php'))
        ->map(fn (SplFileInfo $file): string => $file->getContents())
        ->implode("\n");
}

it('has at least one trigger in application code for every catalog event', function () {
    $source = integrationAppSource();

    $untriggered = collect(NotificationEvent::cases())
        ->reject(fn (NotificationEvent $event): bool => preg_match('/NotificationEvent::'.$event->name.'\b/', $source) === 1)
        ->map(fn (NotificationEvent $event): string => $event->value)
        ->values()
        ->all();

    expect($untriggered)->toBe([]);
});
