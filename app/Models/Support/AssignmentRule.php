<?php

namespace App\Models\Support;

use App\Enums\Support\RuleEvent;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Services\Support\Rules\RuleDefinitionValidator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Atama/yönlendirme kuralı: koşullar (hepsi AND) ve eylem listesi. JSON bir yapılandırmadır, ana veri değildir.
 *
 * @property RuleEvent $event
 * @property list<array{field: string, operator: string, value?: mixed}> $conditions
 * @property list<array{type: string, value?: mixed}> $actions
 */
#[Fillable(['name', 'event', 'position', 'is_active', 'stop_on_match', 'conditions', 'actions'])]
class AssignmentRule extends Model
{
    use LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'support_assignment_rules';

    protected static string $activityLogName = 'support';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['name', 'event', 'position', 'is_active', 'stop_on_match'];

    protected static function booted(): void
    {
        // Kural tanımı beyaz listeye uymadan kaydedilemez (panel, içe aktarma, kod — hepsi).
        static::saving(function (self $rule): void {
            app(RuleDefinitionValidator::class)->validate($rule->conditions ?? [], $rule->actions ?? []);
        });
    }

    protected function casts(): array
    {
        return [
            'event' => RuleEvent::class,
            'is_active' => 'boolean',
            'stop_on_match' => 'boolean',
            'conditions' => 'array',
            'actions' => 'array',
        ];
    }
}
