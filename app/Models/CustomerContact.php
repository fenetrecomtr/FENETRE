<?php

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Müşteriye bağlı iletişim kişisi; müşteri başına en fazla bir birincil kişi olur. */
#[Fillable(['name', 'job_title', 'email', 'phone', 'is_primary'])]
class CustomerContact extends Model
{
    use LogsModelActivity, TracksAuthors;

    protected static string $activityLogName = 'customers';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['name', 'job_title', 'email', 'phone', 'is_primary'];

    protected static function booted(): void
    {
        static::saved(function (self $contact): void {
            if ($contact->is_primary) {
                static::query()
                    ->where('customer_id', $contact->customer_id)
                    ->whereKeyNot($contact->getKey())
                    ->update(['is_primary' => false]);
            }
        });
    }

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
