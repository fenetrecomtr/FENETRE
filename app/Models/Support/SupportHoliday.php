<?php

namespace App\Models\Support;

use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\TracksAuthors;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Resmî/şirket tatili: iş saati hesabında kapalı gün veya yarım gün sayılır.
 *
 * @property Carbon $date
 * @property bool $is_recurring_yearly
 * @property string|null $half_day_closes_at "HH:MM:SS"
 */
#[Fillable(['name', 'date', 'is_recurring_yearly', 'half_day_closes_at'])]
class SupportHoliday extends Model
{
    use HasCleanTranslations, TracksAuthors;

    protected $table = 'support_holidays';

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_recurring_yearly' => 'boolean',
        ];
    }
}
