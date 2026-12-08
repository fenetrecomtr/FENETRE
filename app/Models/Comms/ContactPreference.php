<?php

namespace App\Models\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use Database\Factories\Comms\ContactPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Müşterinin ya da iletişim kişisinin kapatılabilir bir kategoriye (ürün, pazarlama) aboneliği ve onay kanıtı.
 * Zorunlu kategoriler için satır tutulmaz.
 *
 * @property string $contact_type
 * @property int $contact_id
 * @property NotificationCategory $category
 * @property MessageChannel $channel
 * @property bool $is_subscribed
 * @property Carbon|null $consented_at
 */
#[Fillable(['contact_type', 'contact_id', 'category', 'channel', 'is_subscribed', 'consent_source', 'consented_at', 'consent_ip'])]
class ContactPreference extends Model
{
    /** @use HasFactory<ContactPreferenceFactory> */
    use HasFactory;

    public const TYPE_CUSTOMER = 'customer';

    public const TYPE_CONTACT = 'customer_contact';

    protected $table = 'comms_contact_preferences';

    protected $hidden = ['consent_ip'];

    protected function casts(): array
    {
        return [
            'category' => NotificationCategory::class,
            'channel' => MessageChannel::class,
            'is_subscribed' => 'boolean',
            'consented_at' => 'datetime',
        ];
    }
}
