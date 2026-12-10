<?php

use App\Enums\Comms\NotificationEvent;
use Illuminate\Support\Facades\File;

/**
 * Bildirim kataloğundaki her olayın uygulama kodunda en az bir tetikleyicisi olmalıdır. Katalog tanımı, fabrikalar ve
 * testler tetikleyici sayılmaz; yorum satırları da sayılmaz. Yalnız doğrudan `NotificationEvent::X` kullanımı tetikleyici kabul edilir.
 */
/** PHP kaynağından yorumları ayıklar: yalnız yorumda geçen bir olay adı tetikleyici sayılmaz. */
function integrationCodeWithoutComments(string $php): string
{
    return collect(token_get_all($php))
        ->reject(fn (mixed $token): bool => is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true))
        ->map(fn (mixed $token): string => is_array($token) ? $token[1] : $token)
        ->implode('');
}

function integrationAppSource(): string
{
    return collect(File::allFiles(app_path()))
        ->reject(fn (SplFileInfo $file): bool => $file->getPathname() === app_path('Enums/Comms/NotificationEvent.php'))
        ->map(fn (SplFileInfo $file): string => integrationCodeWithoutComments($file->getContents()))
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
