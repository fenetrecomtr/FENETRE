<?php

namespace App\Models\Support;

use App\Enums\Support\DeflectionEvent;
use Illuminate\Database\Eloquent\Model;

/**
 * Bilgi bankası öneri olayı (ekle-yalnız).
 *
 * @property DeflectionEvent $event
 */
class Deflection extends Model
{
    protected $table = 'support_deflections';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'event' => DeflectionEvent::class,
            'created_at' => 'datetime',
        ];
    }
}
