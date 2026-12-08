<?php

namespace App\Listeners;

use Illuminate\Support\Collection;
use Spatie\LaravelSettings\Events\SavingSettings;
use Spatie\LaravelSettings\Events\SettingsSaved;

/**
 * Ayar sayfası kayıtlarını etkinlik günlüğüne (`settings`) alan farkıyla yazar: `{alan: önce/sonra}`.
 * Eski değerler yalnızca kayıt öncesi olayında (`SavingSettings`) bulunur; fark orada hesaplanır ve kayıt
 * başarıyla tamamlandığında (`SettingsSaved`) yazılır. Sır ve kişisel alan temizliğini günlük sanitizer'ı yapar.
 * Tek kaynak bu dinleyicidir: form eylemleri ayrıca günlük üretmez.
 */
final class LogSettingsChange
{
    /** @var array<int, array{old: array<string, mixed>, new: array<string, mixed>}> Nesne kimliği => hesaplanmış fark. */
    private array $pending = [];

    public function handleSaving(SavingSettings $event): void
    {
        /** @var Collection<string, mixed> $previous */
        $previous = $event->originalValues ?? collect();

        $old = [];
        $new = [];

        foreach ($event->properties as $name => $value) {
            $before = $previous->get($name);

            if (json_encode($before) !== json_encode($value)) {
                $old[$name] = $before;
                $new[$name] = $value;
            }
        }

        $this->pending[spl_object_id($event->settings)] = ['old' => $old, 'new' => $new];
    }

    public function handleSaved(SettingsSaved $event): void
    {
        $diff = $this->pending[spl_object_id($event->settings)] ?? null;
        unset($this->pending[spl_object_id($event->settings)]);

        if ($diff === null || $diff['new'] === []) {
            return;
        }

        activity('settings')
            ->event('updated')
            ->withChanges(['attributes' => $diff['new'], 'old' => $diff['old']])
            ->withProperty('settings', $event->settings::class)
            ->log('updated');
    }
}
