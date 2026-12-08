<?php

namespace App\Models\Comms;

use App\Models\User;
use Database\Factories\Comms\UserNotificationPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Yönetici kullanıcının bir olay-kanal hücresini kendi adına açıp kapatması.
 * Yalnız sistem kuralında kilitli olmayan hücreler için geçerlidir; kritik olaylar bunu aşar.
 */
#[Fillable(['user_id', 'event', 'channel', 'is_enabled'])]
class UserNotificationPreference extends Model
{
    /** @use HasFactory<UserNotificationPreferenceFactory> */
    use HasFactory;

    protected $table = 'comms_user_preferences';

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
