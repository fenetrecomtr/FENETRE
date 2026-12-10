<?php

/**
 * Etkinlik günlüğüne yazılan her olay adının beş dilde çevirisi olmalı; yoksa günlükte ham anahtar görünür.
 */
it('translates every audited event name in every language', function (): void {
    $source = collect(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS)))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php')
        ->map(fn (SplFileInfo $file): string => (string) file_get_contents($file->getPathname()))
        ->implode("\n");

    preg_match_all("/(?:BillingAudit|LicenseAudit|TicketActivity)::record\\([^,]+,\\s*'([a-z_]+)'/", $source, $audit);
    preg_match_all("/SecurityLog::\\w+\\('([a-z_]+)'/", $source, $security);

    $events = collect([...$audit[1], ...$security[1]])->unique();

    foreach (array_keys(config('locales.supported')) as $locale) {
        $translated = array_keys(trans('activity.events', [], $locale));

        expect($events->diff($translated)->values()->all())->toBe([], "Eksik etkinlik çevirisi ({$locale})");
    }
});
