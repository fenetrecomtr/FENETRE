<?php

namespace App\Models\Ops;

use App\Models\Concerns\HasPublicId;
use App\Models\User;
use App\Services\Ops\Deploy\DeploymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bir sürümün sunucuya dağıtım kaydı. Kayıtlar sunucu betikleriyle (`ops:deploy:record`) yazılır;
 * panelde yalnız okunur. Satır silinmez; yalnız durum ve bitiş bilgisi ilerler.
 *
 * @property string $version
 * @property string|null $git_sha
 * @property DeploymentStatus $status
 * @property string $release_directory
 * @property string|null $package_sha256
 * @property int|null $previous_deployment_id
 * @property int $migrations_ran
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property string|null $failure_stage
 * @property string|null $notes
 */
#[Fillable([
    'version', 'git_sha', 'status', 'release_directory', 'package_sha256', 'previous_deployment_id',
    'migrations_ran', 'started_at', 'finished_at', 'failure_stage', 'notes', 'created_by',
])]
class Deployment extends Model
{
    use HasPublicId;

    protected $table = 'deployments';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => DeploymentStatus::class,
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'migrations_ran' => 'integer',
        ];
    }

    /** @return BelongsTo<self, $this> */
    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_deployment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
