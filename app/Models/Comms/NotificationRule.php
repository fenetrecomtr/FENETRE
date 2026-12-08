<?php

namespace App\Models\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Enums\UserRole;
use Database\Factories\Comms\NotificationRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Bildirim matrisinin tek hücresi: olay x kitle (rol / müşteri / kişi) x kanal -> açık/kapalı.
 * `audience_role` yalnız `audience_type = role` iken doludur (diğerlerinde boş metin).
 *
 * @property NotificationEvent $event
 * @property MessageChannel $channel
 * @property bool $is_enabled
 * @property bool $is_locked
 * @property string $audience_type
 * @property string $audience_role
 */
#[Fillable(['event', 'audience_type', 'audience_role', 'channel', 'is_enabled', 'is_locked', 'updated_by'])]
class NotificationRule extends Model
{
    /** @use HasFactory<NotificationRuleFactory> */
    use HasFactory;

    public const TYPE_ROLE = 'role';

    protected $table = 'comms_notification_rules';

    protected function casts(): array
    {
        return [
            'event' => NotificationEvent::class,
            'channel' => MessageChannel::class,
            'is_enabled' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public function role(): ?UserRole
    {
        return $this->audience_role === '' ? null : UserRole::tryFrom($this->audience_role);
    }
}
