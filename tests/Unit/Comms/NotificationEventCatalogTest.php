<?php

use App\Enums\Comms\Audience;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Services\Comms\PlaceholderEngine;
use App\Support\Lang\Locales;
use Illuminate\Support\Facades\Lang;

it('uses unique snake_case dotted event keys', function () {
    $keys = NotificationEvent::keys();

    expect($keys)->toHaveCount(count(array_unique($keys)))
        ->and(count($keys))->toBeGreaterThanOrEqual(60);

    foreach ($keys as $key) {
        expect($key)->toMatch('/^[a-z]+(_[a-z]+)*\.[a-z]+(_[a-z]+)*$/');
    }
});

it('gives every staff audience a role or permission rule', function (NotificationEvent $event) {
    $spec = $event->spec();

    expect(! $spec->hasAudience(Audience::Staff) || $spec->permission !== null || $spec->roles !== [])->toBeTrue("{$event->value} yönetici kitlesine izin/rol sınırı gerekir");
})->with(NotificationEvent::cases());

it('defines a default template text in every language for each channel of each event', function (NotificationEvent $event) {
    $spec = $event->spec();
    $channels = collect($spec->allChannels())->map(fn (MessageChannel $c): MessageChannel => $c->templateChannel())->unique();

    foreach (Locales::codes() as $locale) {
        $get = fn (string $field): ?string => Lang::has("notification_events.{$event->value}.{$field}", $locale, false)
            ? (string) Lang::get("notification_events.{$event->value}.{$field}", [], $locale, false)
            : null;

        expect($get('label'))->not->toBeEmpty("{$event->value}/{$locale} etiket");

        if ($channels->contains(MessageChannel::Mail)) {
            expect($get('subject'))->not->toBeEmpty("{$event->value}/{$locale} konu")
                ->and($get('body'))->not->toBeEmpty("{$event->value}/{$locale} gövde");
        }

        if ($channels->contains(MessageChannel::Database) || $channels->contains(MessageChannel::Sms)) {
            expect($get('short'))->not->toBeEmpty("{$event->value}/{$locale} kısa metin");
        }
    }
})->with(NotificationEvent::cases());

it('only uses whitelisted variables in default template texts', function (NotificationEvent $event) {
    $engine = new PlaceholderEngine;

    foreach (Locales::codes() as $locale) {
        foreach (['subject', 'body', 'short'] as $field) {
            $key = "notification_events.{$event->value}.{$field}";

            if (Lang::has($key, $locale, false)) {
                expect($engine->unknownPaths((string) Lang::get($key, [], $locale, false), $event->spec()->allowedVariables()))->toBe([], "{$event->value}/{$locale}/{$field}");
            }
        }
    }
})->with(NotificationEvent::cases());

it('has a button label for every action key', function () {
    foreach (NotificationEvent::cases() as $event) {
        if ($event->spec()->action !== null) {
            foreach (Locales::codes() as $locale) {
                expect(Lang::has("notification_events.actions.{$event->spec()->action}", $locale, false))->toBeTrue();
            }
        }
    }
});
