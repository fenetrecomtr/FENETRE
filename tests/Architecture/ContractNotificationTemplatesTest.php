<?php

use App\Enums\Comms\EventSpec;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use Tests\Architecture\LangCatalog;

/*
| Olay kataloğu (`NotificationEvent`) tek kaynaktır: her olayın varsayılan şablonu 5 dilde bulunur, kanalına uygun alanlara sahiptir
| ve şablondaki her değişken olayın izinli değişken listesindedir. Şablon anahtarı = olay anahtarı + kanal.
*/

/** Bir olayın şablon alanları için dil dosyası yolu (`olay.anahtarı` -> `notification_events.olay.anahtarı.alan`). */
function eventTemplateText(string $locale, NotificationEvent $event, string $field): ?string
{
    $value = LangCatalog::entries($locale)['notification_events.'.$event->value.'.'.$field] ?? null;

    return is_string($value) ? $value : null;
}

/** Olayın kanallarına göre zorunlu şablon alanları. */
function requiredEventFields(NotificationEvent $event): array
{
    $channels = $event->spec()->allChannels();
    $fields = ['label'];

    if (in_array(MessageChannel::Mail, $channels, true)) {
        array_push($fields, 'subject', 'body');
    }

    if (array_diff(array_map(fn (MessageChannel $channel): string => $channel->value, $channels), ['mail', 'broadcast']) !== []) {
        $fields[] = 'short';
    }

    return $fields;
}

it('has a catalog of events', function () {
    expect(count(NotificationEvent::cases()))->toBeGreaterThan(50);
});

it('has every event template in every language with the fields its channels need', function (string $locale) {
    $missing = [];

    foreach (NotificationEvent::cases() as $event) {
        foreach (requiredEventFields($event) as $field) {
            if (trim((string) eventTemplateText($locale, $event, $field)) === '') {
                $missing[] = $event->value.'.'.$field;
            }
        }
    }

    expect(array_slice($missing, 0, 10))->toBe([], "{$locale}: eksik olay şablonu alanları");
})->with(LangCatalog::REQUIRED);

it('uses only allowed variables in every event template', function (string $locale) {
    $offenders = [];

    foreach (NotificationEvent::cases() as $event) {
        $allowed = [...EventSpec::BASE_VARIABLES, ...$event->spec()->variables];

        foreach (['subject', 'body', 'short'] as $field) {
            foreach (LangCatalog::placeholders((string) eventTemplateText($locale, $event, $field)) as $placeholder) {
                // `{{ date:yol }}`, `{{ money:yol }}` yardımcıları değişken yolundan önce çözülür.
                $path = preg_replace('/^\{\{ (?:\w+:)?(.+) \}\}$/', '$1', $placeholder);

                if (str_starts_with($placeholder, '{{') && ! in_array($path, $allowed, true)) {
                    $offenders[] = "{$event->value}.{$field}: {$path}";
                }
            }
        }
    }

    expect(array_slice($offenders, 0, 10))->toBe([], "{$locale}: katalogda tanımsız şablon değişkeni");
})->with(LangCatalog::REQUIRED);

it('keeps the template placeholders identical across languages', function (string $locale) {
    $mismatches = [];

    foreach (NotificationEvent::cases() as $event) {
        foreach (['subject', 'body', 'short'] as $field) {
            $source = eventTemplateText('tr', $event, $field);
            $target = eventTemplateText($locale, $event, $field);

            if ($source !== null && $target !== null && LangCatalog::placeholders($source) !== LangCatalog::placeholders($target)) {
                $mismatches[] = $event->value.'.'.$field;
            }
        }
    }

    expect(array_slice($mismatches, 0, 10))->toBe([], "{$locale}: olay şablonu yer tutucu uyumsuzluğu");
})->with(['en', 'de', 'fr', 'nl']);

it('has no template text for an event that is not in the catalog', function () {
    $known = array_map(fn (NotificationEvent $event): string => $event->value, NotificationEvent::cases());
    $groups = LangCatalog::groups('tr')['notification_events'];
    $unknown = [];

    foreach (array_keys($groups) as $key) {
        // `olay.anahtarı.alan` -> `olay.anahtarı`; `actions.*` olay değildir.
        $event = implode('.', array_slice(explode('.', $key), 0, 2));

        if (! str_starts_with($key, 'actions.') && ! in_array($event, $known, true)) {
            $unknown[$event] = true;
        }
    }

    expect(array_keys($unknown))->toBe([], 'Katalogda olmayan olay şablonları');
});

it('resolves every event action label in every language', function (string $locale) {
    $missing = [];

    foreach (NotificationEvent::cases() as $event) {
        $action = $event->spec()->action;

        if ($action !== null && trim((string) (LangCatalog::entries($locale)['notification_events.actions.'.$action] ?? '')) === '') {
            $missing[] = $event->value.' -> '.$action;
        }
    }

    expect($missing)->toBe([], "{$locale}: eksik düğme etiketi");
})->with(LangCatalog::REQUIRED);
