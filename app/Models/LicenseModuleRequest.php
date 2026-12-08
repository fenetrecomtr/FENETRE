<?php

namespace App\Models;

use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\Billing\Order;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Database\Factories\LicenseModuleRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * ERP kurulumundan gelen modül satın alma talebi. Bir lisans+modül için en çok bir açık talep bulunur;
 * tekrar eden çağrılar `request_count` değerini artırır.
 *
 * @property ModuleRequestStatus $status
 * @property Carbon $first_requested_at
 * @property Carbon $last_requested_at
 * @property Carbon|null $handled_at
 */
#[Fillable(['license_id', 'module_id', 'order_id', 'status', 'request_count', 'first_requested_at', 'last_requested_at', 'last_ip', 'handled_by', 'handled_at', 'handling_note'])]
class LicenseModuleRequest extends Model
{
    /** @use HasFactory<LicenseModuleRequestFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected static string $activityLogName = 'licensing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['license_id', 'module_id', 'order_id', 'status', 'handled_by', 'handled_at', 'handling_note'];

    protected function casts(): array
    {
        return [
            'status' => ModuleRequestStatus::class,
            'first_requested_at' => 'datetime',
            'last_requested_at' => 'datetime',
            'handled_at' => 'datetime',
            'request_count' => 'integer',
        ];
    }

    /** @return BelongsTo<License, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return BelongsTo<Order, $this> Talebi karşılayan (tahsilat linki) sipariş. */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Talep hâlâ işlem bekliyor mu? */
    public function isOpen(): bool
    {
        return in_array($this->status, [ModuleRequestStatus::Open, ModuleRequestStatus::InProgress], true);
    }
}
