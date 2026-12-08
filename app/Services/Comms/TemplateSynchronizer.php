<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\CommsTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

/**
 * `lang/{dil}/notification_events.php` varsayılan metinlerini `comms_templates` tablosuna taşır.
 *
 * Eksik şablonlar eklenir; panelden özelleştirilmiş (`customized_at` dolu) şablonlara dokunulmaz;
 * özelleştirilmemiş şablonlar dil dosyasındaki güncel metne çekilir ve sürümü artar. Her değişiklik sürüm tablosuna yazılır.
 */
class TemplateSynchronizer
{
    /** @return array{created: int, updated: int, unchanged: int, skipped_customized: int} */
    public function sync(): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped_customized' => 0];

        foreach (NotificationEvent::cases() as $event) {
            foreach ($this->channelsOf($event) as $channel) {
                $outcome = DB::transaction(fn (): string => $this->syncOne($event, $channel));
                $stats[$outcome]++;
            }
        }

        return $stats;
    }

    /** Şablonu dil dosyasındaki varsayılana döndürür (yeni sürüm olarak kaydeder). */
    public function reset(CommsTemplate $template, ?int $userId = null): CommsTemplate
    {
        return DB::transaction(function () use ($template, $userId): CommsTemplate {
            $template->fill($this->defaults($template->event, $template->channel));
            $template->customized_at = null;
            $template->version++;
            $template->save();
            $template->recordVersion($userId, 'reset');

            return $template;
        });
    }

    /** @return list<MessageChannel> Olayın şablon gerektiren kanalları (yayın, panel bildirimi şablonunu kullanır) */
    private function channelsOf(NotificationEvent $event): array
    {
        $channels = [];

        foreach ($event->spec()->allChannels() as $channel) {
            $channels[$channel->templateChannel()->value] = $channel->templateChannel();
        }

        return array_values($channels);
    }

    /** @return 'created'|'updated'|'unchanged'|'skipped_customized' */
    private function syncOne(NotificationEvent $event, MessageChannel $channel): string
    {
        $template = CommsTemplate::query()->withTrashed()->forEvent($event, $channel)->first();
        $defaults = $this->defaults($event, $channel);

        if ($template === null) {
            $template = CommsTemplate::query()->create([
                ...$defaults,
                'event' => $event,
                'channel' => $channel,
                'is_active' => true,
                'is_system' => true,
                'version' => 1,
            ]);
            $template->recordVersion(null, 'seed');

            return 'created';
        }

        if ($template->customized_at !== null) {
            return 'skipped_customized';
        }

        $template->fill($defaults);

        if (! $template->isDirty()) {
            return 'unchanged';
        }

        $template->version++;
        $template->save();
        $template->recordVersion(null, 'sync');

        return 'updated';
    }

    /**
     * Tüm dillerdeki varsayılan alanlar.
     *
     * @return array<string, mixed>
     */
    private function defaults(NotificationEvent $event, MessageChannel $channel): array
    {
        $spec = $event->spec();
        $bodyKey = $channel === MessageChannel::Mail ? 'body' : 'short';
        $fields = ['body' => $this->perLocale('notification_events.'.$event->value.'.'.$bodyKey)];

        if ($channel !== MessageChannel::Sms) {
            $fields['subject'] = $this->perLocale('notification_events.'.$event->value.'.subject');
        }

        $fields['action_label'] = $spec->action !== null ? $this->perLocale('notification_events.actions.'.$spec->action) : null;
        $fields['action_url_template'] = $spec->action !== null ? '{{ action_url }}' : null;

        return $fields;
    }

    /** @return array<string, string> Dil => metin (yalnız dolu olanlar) */
    private function perLocale(string $key): array
    {
        $values = [];

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            if (Lang::has($key, $locale, false)) {
                $values[$locale] = (string) Lang::get($key, [], $locale, false);
            }
        }

        return $values;
    }
}
