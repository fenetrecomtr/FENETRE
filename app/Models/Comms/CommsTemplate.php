<?php

namespace App\Models\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Database\Factories\Comms\CommsTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Bir olayın bir kanaldaki iletisi (örn. `license.expiring` + `mail`); metinler 5 dilli ve sürümlüdür.
 * Gövde Markdown (e-posta) ya da düz metin (SMS, panel bildirimi) olur; değişkenler `{{ yol }}` biçimindedir.
 *
 * @property NotificationEvent $event
 * @property MessageChannel $channel
 * @property bool $is_active
 * @property bool $is_system
 * @property Carbon|null $customized_at
 * @property int $version
 */
#[Fillable(['event', 'channel', 'subject', 'body', 'action_label', 'action_url_template', 'preheader', 'is_active', 'is_system', 'customized_at', 'version'])]
class CommsTemplate extends Model
{
    /** @use HasFactory<CommsTemplateFactory> */
    use HasFactory, HasPublicId, HasTranslations, LogsModelActivity, SoftDeletes, TracksAuthors;

    /** @var list<string> */
    public array $translatable = ['subject', 'body', 'action_label', 'preheader'];

    protected static string $activityLogName = 'comms';

    /** @var list<string> Gövde metni günlüğe girmez; yalnız durum alanları (içerik farkı sürüm tablosundadır). */
    protected static array $activityLogAttributes = ['event', 'channel', 'is_active', 'customized_at', 'version'];

    protected $table = 'comms_templates';

    protected function casts(): array
    {
        return [
            'event' => NotificationEvent::class,
            'channel' => MessageChannel::class,
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'customized_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /** Varsayılan (dil dosyasındaki) içerikten sapmamış mı? */
    public function isDefault(): bool
    {
        return $this->customized_at === null;
    }

    /** @return HasMany<CommsTemplateVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(CommsTemplateVersion::class, 'template_id')->orderByDesc('version');
    }

    /** Şablonun şu anki içeriğini sürüm tablosuna yazar (salt-ekleme) ve sürüm sınırını korur. */
    public function recordVersion(?int $userId = null, ?string $note = null): CommsTemplateVersion
    {
        $version = $this->versions()->create([
            'version' => $this->version,
            'subject' => $this->getTranslations('subject'),
            'body' => $this->getTranslations('body'),
            'action_label' => $this->getTranslations('action_label'),
            'preheader' => $this->getTranslations('preheader'),
            'changed_by' => $userId,
            'change_note' => $note,
        ]);

        $obsolete = $this->versions()->skip((int) config('comms.templates.max_versions'))->take(PHP_INT_MAX)->pluck('id');

        if ($obsolete->isNotEmpty()) {
            // Toplu silme model olaylarını tetiklemez; salt-ekleme koruması yalnız tek kayıt silmeyi engeller.
            CommsTemplateVersion::query()->whereKey($obsolete)->delete();
        }

        return $version;
    }

    /** Kilitli kitlesi olan veya kritik düzeydeki olayların şablonu pasifleştirilemez (güvenlik iletisi susturulamaz). */
    public function mustStayActive(): bool
    {
        $spec = $this->event->spec();

        return $spec->lockedAudiences !== [] || $spec->severity === NotificationSeverity::Critical;
    }

    /** @param Builder<self> $query */
    public function scopeForEvent($query, NotificationEvent $event, MessageChannel $channel): void
    {
        $query->where('event', $event->value)->where('channel', $channel->templateChannel()->value);
    }
}
