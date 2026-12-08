<?php

namespace App\Models\Monitoring;

use App\Models\Concerns\HasPublicId;
use App\Services\Monitoring\Status\Subscriptions\SubscriberStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Durum sayfası e-posta abonesi. Adres şifreli saklanır (`email_hash` yalnız eşleştirme içindir); abonelik çift
 * onaylıdır ve çıkış kaydı silinmez (bastırma: çıkan adrese tekrar ileti gitmez, yeniden abonelik yeni onay ister).
 *
 * @property string $email
 * @property string $email_hash
 * @property string $locale
 * @property SubscriberStatus $status
 * @property CarbonImmutable|null $confirmation_sent_at
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $unsubscribed_at
 * @property CarbonImmutable|null $last_notified_at
 */
#[Fillable(['email', 'email_hash', 'locale', 'status', 'confirmation_sent_at', 'confirmed_at', 'unsubscribed_at', 'last_notified_at'])]
class ComponentSubscriber extends Model
{
    use HasPublicId;

    protected $table = 'monitoring_component_subscribers';

    protected $hidden = ['email', 'email_hash'];

    protected function casts(): array
    {
        return [
            'email' => 'encrypted',
            'status' => SubscriberStatus::class,
            'confirmation_sent_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'unsubscribed_at' => 'immutable_datetime',
            'last_notified_at' => 'immutable_datetime',
        ];
    }
}
