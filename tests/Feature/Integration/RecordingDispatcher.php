<?php

namespace Tests\Feature\Integration;

use App\Enums\Comms\NotificationEvent;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\NotificationDispatcher;

/**
 * Bildirim dağıtıcısının test ikizi: gönderim yapmaz, aldığı olay + bağlamı sırayla kaydeder.
 * Entegrasyon dinleyicilerinin "doğru olayı doğru bağlamla çağırıyor mu" sorusunu yanıtlamak için kullanılır.
 */
final class RecordingDispatcher extends NotificationDispatcher
{
    /** @var list<array{event: NotificationEvent, context: array<string, mixed>}> */
    public array $calls = [];

    public function __construct() {}

    public static function install(): self
    {
        $recorder = new self;
        app()->instance(NotificationDispatcher::class, $recorder);

        return $recorder;
    }

    public function dispatch(NotificationEvent|string $event, array $context = []): DispatchResult
    {
        $this->calls[] = ['event' => is_string($event) ? NotificationEvent::from($event) : $event, 'context' => $context];

        return new DispatchResult;
    }

    /** @return list<string> Kaydedilen olay anahtarları (sırayla) */
    public function events(): array
    {
        return array_map(fn (array $call): string => $call['event']->value, $this->calls);
    }

    /** @return array<string, mixed>|null İlk eşleşen çağrının bağlamı */
    public function contextOf(NotificationEvent $event): ?array
    {
        foreach ($this->calls as $call) {
            if ($call['event'] === $event) {
                return $call['context'];
            }
        }

        return null;
    }

    public function count(NotificationEvent $event): int
    {
        return count(array_filter($this->calls, fn (array $call): bool => $call['event'] === $event));
    }
}
