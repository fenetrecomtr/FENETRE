<?php

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** Müşteriye bağlı iletişim kişisi; müşteri başına en fazla bir birincil kişi olur. */
#[Fillable(['name', 'job_title', 'email', 'phone', 'is_primary', 'receives_billing'])]
class CustomerContact extends Model
{
    use LogsModelActivity, TracksAuthors;

    protected static string $activityLogName = 'customers';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['name', 'job_title', 'email', 'phone', 'is_primary', 'receives_billing'];

    protected static function booted(): void
    {
        static::saved(function (self $contact): void {
            if (! $contact->is_primary) {
                return;
            }

            // Eski birincil kişiler satır kilidiyle ve model üzerinden düşürülür: etkinlik günlüğü ile `updated_by` işlenir
            // ve eşzamanlı iki kayıt birden birincil bırakmaz.
            DB::transaction(function () use ($contact): void {
                static::query()
                    ->where('customer_id', $contact->customer_id)
                    ->whereKeyNot($contact->getKey())
                    ->where('is_primary', true)
                    ->lockForUpdate()
                    ->get()
                    ->each(fn (self $other): bool => $other->update(['is_primary' => false]));
            });
        });
    }

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'receives_billing' => 'boolean'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
