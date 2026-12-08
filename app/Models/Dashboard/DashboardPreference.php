<?php

namespace App\Models\Dashboard;

use App\Models\User;
use App\Policies\DashboardPreferencePolicy;
use App\Support\Dashboard\DashboardRangePreset;
use Database\Factories\Dashboard\DashboardPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bir kullanıcının Kontrol Paneli görünüm tercihi (kullanıcı başına tek satır).
 *
 * `layout` ana veri değil arayüz tercihidir ve yalnız kayıt defterindeki bileşen anahtarlarını taşır; sınıf adı
 * ASLA saklanmaz. Değişiklikler `version` ile iyimser kilitlenir (bkz. `DashboardPreferenceRepository`).
 *
 * @property array{order?: list<string>, hidden?: list<string>, spans?: array<string, int>} $layout
 * @property DashboardRangePreset $default_range
 * @property int $version
 */
#[Fillable(['user_id', 'layout', 'default_range', 'default_currency'])]
#[UsePolicy(DashboardPreferencePolicy::class)]
class DashboardPreference extends Model
{
    /** @use HasFactory<DashboardPreferenceFactory> */
    use HasFactory;

    protected $attributes = [
        'default_range' => 'last_30_days',
        'version' => 1,
    ];

    protected function casts(): array
    {
        return [
            'layout' => 'array',
            'default_range' => DashboardRangePreset::class,
            'version' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
