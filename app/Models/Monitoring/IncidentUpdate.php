<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\IncidentUpdateKind;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\Monitoring\IncidentUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Olay güncelleme zincirinin bir halkası (araştırılıyor, belirlendi, izleniyor, çözüldü, not). Salt-ekleme;
 * metin çevrilebilirdir (dil => metin), sistemin yazdığı otomatik halkalarda boş olabilir.
 *
 * @property IncidentUpdateKind $kind
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['incident_id', 'kind', 'body', 'is_public', 'created_by', 'created_at'])]
class IncidentUpdate extends Model
{
    /** @use HasFactory<IncidentUpdateFactory> */
    use HasCleanTranslations, HasFactory;

    protected $table = 'monitoring_incident_updates';

    public $timestamps = false;

    /** @var list<string> */
    public array $translatable = ['body'];

    protected function casts(): array
    {
        return [
            'kind' => IncidentUpdateKind::class,
            'is_public' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<MonitoringIncident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(MonitoringIncident::class, 'incident_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
