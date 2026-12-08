<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Halka açık durum sayfasındaki bir hizmet bileşeni (lisans API'si, güncelleme dağıtımı, web sitesi, destek).
 * Müşteri kurulumlarından bağımsızdır; sayfada yalnız bu kayıtlar ve toplu sonuçları görünür.
 *
 * `state` iç kontrolün (ya da yöneticinin) sonucudur; `status_override` doluyken sayfada o gösterilir.
 *
 * @property string $key
 * @property string $group_key
 * @property HealthState $state
 * @property HealthState|null $status_override
 * @property CarbonImmutable|null $state_since
 * @property CarbonImmutable|null $last_evaluated_at
 * @property bool $is_public
 * @property int $sort
 * @property string|null $check_class
 */
#[Fillable(['key', 'group_key', 'name', 'description', 'sort', 'is_public', 'check_class', 'status_override'])]
class Component extends Model
{
    use HasCleanTranslations, HasPublicId, LogsModelActivity, TracksAuthors;

    protected $table = 'monitoring_components';

    protected static string $activityLogName = 'monitoring';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['key', 'group_key', 'name', 'sort', 'is_public', 'check_class', 'status_override'];

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected $attributes = [
        'group_key' => 'platform',
        'sort' => 0,
        'is_public' => true,
        'state' => 'up',
    ];

    protected function casts(): array
    {
        return [
            'state' => HealthState::class,
            'status_override' => HealthState::class,
            'is_public' => 'boolean',
            'state_since' => 'immutable_datetime',
            'last_evaluated_at' => 'immutable_datetime',
        ];
    }

    /** Sayfada gösterilen durum: yönetici geçersiz kılması varsa o, yoksa kontrol sonucu. */
    public function effectiveState(): HealthState
    {
        return $this->status_override ?? $this->state;
    }

    /** @return HasMany<ComponentDaily, $this> */
    public function daily(): HasMany
    {
        return $this->hasMany(ComponentDaily::class, 'component_id');
    }
}
