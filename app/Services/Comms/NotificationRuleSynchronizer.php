<?php

namespace App\Services\Comms;

use App\Auth\RolePermissions;
use App\Enums\Comms\Audience;
use App\Enums\Comms\NotificationEvent;
use App\Enums\UserRole;
use App\Models\Comms\NotificationRule;

/**
 * Olay kataloğundaki varsayılanlardan bildirim matrisi (`comms_notification_rules`) satırlarını üretir.
 * Yalnız eksik hücreler eklenir; yöneticinin matriste yaptığı değişiklikler bu işlemle ezilmez.
 */
class NotificationRuleSynchronizer
{
    /** @return int Eklenen hücre sayısı */
    public function sync(): int
    {
        $created = 0;

        foreach (NotificationEvent::cases() as $event) {
            $spec = $event->spec();

            foreach ($spec->audienceList() as $audience) {
                foreach ($this->audienceKeys($event, $audience) as [$type, $role]) {
                    foreach ($spec->channelsFor($audience) as $channel) {
                        $rule = NotificationRule::query()->firstOrCreate(
                            ['event' => $event->value, 'audience_type' => $type, 'audience_role' => $role, 'channel' => $channel->value],
                            ['is_enabled' => $spec->isDefaultEnabled($audience, $channel), 'is_locked' => $spec->isLocked($audience)],
                        );

                        $created += $rule->wasRecentlyCreated ? 1 : 0;
                    }
                }
            }
        }

        return $created;
    }

    /**
     * Kitlenin matris sütunları: yönetici kitlesi için olayı alabilen roller, diğerleri için tek sütun.
     * Doğrudan ilgili kullanıcıya giden (`user`) olaylar matriste yer almaz.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function audienceKeys(NotificationEvent $event, Audience $audience): array
    {
        return match ($audience) {
            Audience::Staff => array_map(
                fn (UserRole $role): array => [NotificationRule::TYPE_ROLE, $role->value],
                array_values(array_filter(UserRole::cases(), fn (UserRole $role): bool => $this->roleQualifies($event, $role))),
            ),
            Audience::Customer, Audience::Contact => [[$audience->value, '']],
            Audience::User => [],
        };
    }

    private function roleQualifies(NotificationEvent $event, UserRole $role): bool
    {
        $spec = $event->spec();

        if ($spec->roles !== [] && ! in_array($role, $spec->roles, true)) {
            return false;
        }

        return $spec->permission === null || RolePermissions::allows($role, $spec->permission);
    }
}
