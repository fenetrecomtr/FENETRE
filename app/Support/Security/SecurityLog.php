<?php

namespace App\Support\Security;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/**
 * Güvenlik olaylarını (`security`) ve kimlik doğrulama olaylarını (`auth`) etkinlik günlüğüne yazar.
 * Yapan kişi oturumdaki kullanıcıdır; komut/kuyruk gibi oturumsuz yollarda `source` özelliği yazılır.
 * Parola, MFA sırrı ve ham e-posta ASLA verilmez; sanitizer ikinci bir güvence olarak çalışır.
 */
final class SecurityLog
{
    /**
     * Güvenlik günlüğüne kayıt ekler.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function security(string $event, ?User $subject = null, array $properties = []): ?Activity
    {
        return self::write('security', $event, $subject, $properties);
    }

    /**
     * Kimlik doğrulama günlüğüne kayıt ekler.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function auth(string $event, ?User $subject = null, array $properties = []): ?Activity
    {
        return self::write('auth', $event, $subject, $properties);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private static function write(string $log, string $event, ?User $subject, array $properties): ?Activity
    {
        $logger = activity($log)->event($event)->withProperties($properties + [
            'ip' => request()->ip(),
            'source' => app()->runningInConsole() ? 'cli' : 'web',
        ]);

        if ($subject !== null) {
            $logger->performedOn($subject);
        }

        /** @var Activity|null */
        return $logger->log($event);
    }
}
