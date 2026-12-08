<?php

namespace App\Models\Support;

use App\Enums\Support\MailboxDriver;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\TracksAuthors;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Gelen destek e-posta kutusu. Sırlar şifreli saklanır ve hiçbir çıktıda görünmez.
 *
 * @property MailboxDriver $driver
 */
#[Fillable(['name', 'driver', 'provider', 'address', 'queue_id', 'webhook_secret', 'host', 'port', 'encryption', 'username', 'password', 'folder', 'is_active'])]
#[Hidden(['webhook_secret', 'password'])]
class SupportMailbox extends Model
{
    use HasPublicId, SoftDeletes, TracksAuthors;

    protected $table = 'support_mailboxes';

    protected function casts(): array
    {
        return [
            'driver' => MailboxDriver::class,
            'webhook_secret' => 'encrypted',
            'password' => 'encrypted',
            'is_active' => 'boolean',
            'last_polled_at' => 'datetime',
            'last_received_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SupportQueue, $this> */
    public function queue(): BelongsTo
    {
        return $this->belongsTo(SupportQueue::class, 'queue_id');
    }
}
