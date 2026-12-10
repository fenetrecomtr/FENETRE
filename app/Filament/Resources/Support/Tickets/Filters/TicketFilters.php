<?php

namespace App\Filament\Resources\Support\Tickets\Filters;

use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Enums\Support\TicketType;
use App\Models\Customer;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportTag;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Support\Lang\Locales;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Talep listesinin gelişmiş filtre seti. Filtreler birbirine AND ile bağlanır; durumları oturumda saklanır
 * (`persistFiltersInSession`), böylece ajan kendi çalışma görünümünü sayfalar arasında korur.
 */
class TicketFilters
{
    /** Aranabilir seçeneklerde tek seferde döndürülen en çok kayıt. */
    private const OPTION_LIMIT = 50;

    /** @return array<int, BaseFilter> */
    public static function make(): array
    {
        return [
            SelectFilter::make('status')->label(__('support_panel.fields.status'))->options(TicketStatus::class)->multiple(),
            SelectFilter::make('priority')->label(__('support_panel.fields.priority'))->options(TicketPriority::class)->multiple(),
            SelectFilter::make('queue_id')
                ->label(__('support_panel.fields.queue'))
                ->options(fn (): array => SupportQueue::query()->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                ->multiple(),
            SelectFilter::make('assignee_id')
                ->label(__('support_panel.fields.assignee'))
                ->options(fn (): array => User::query()
                    ->whereIn('id', Ticket::query()->whereNotNull('assignee_id')->select('assignee_id'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->multiple(),
            SelectFilter::make('channel')->label(__('support_panel.fields.channel'))->options(TicketChannel::class)->multiple(),
            SelectFilter::make('type')->label(__('support_panel.fields.type'))->options(TicketType::class)->multiple(),
            SelectFilter::make('category_id')
                ->label(__('support_panel.fields.category'))
                ->options(fn (): array => SupportCategory::query()->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                ->multiple(),
            SelectFilter::make('tags')
                ->label(__('support_panel.fields.tags'))
                ->relationship('tags', 'name')
                ->options(fn (): array => SupportTag::query()->orderBy('name')->pluck('name', 'id')->all())
                ->multiple(),
            SelectFilter::make('customer_id')
                ->label(__('support_panel.fields.customer'))
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => Customer::query()
                    ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->limit(self::OPTION_LIMIT)
                    ->pluck('name', 'id')
                    ->all())
                ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find((int) $value)?->name),
            self::slaState(),
            self::requesterEmail(),
            self::dateRange('created_at', __('support_panel.fields.created_at')),
            self::dateRange('resolved_at', __('support_panel.fields.resolved_at')),
        ];
    }

    /** SLA durumu: riskte (uyarı verilmiş), ihlal edilmiş veya sorunsuz. */
    private static function slaState(): SelectFilter
    {
        return SelectFilter::make('sla_state')
            ->label(__('support_panel.fields.sla'))
            ->options([
                'at_risk' => __('support_panel.sla.at_risk'),
                'breached' => __('support_panel.sla.breached'),
                'on_track' => __('support_panel.sla.on_track'),
            ])
            ->query(fn (Builder $query, array $data): Builder => self::applySlaState($query, $data['value'] ?? null));
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    private static function applySlaState(Builder $query, ?string $state): Builder
    {
        return match ($state) {
            'at_risk' => $query->slaAtRisk(),
            'breached' => $query->open()->slaBreached(),
            'on_track' => $query->open()->whereNull('first_response_warned_at')->whereNull('resolution_warned_at')
                ->whereNull('first_response_breached_at')->whereNull('resolution_breached_at'),
            default => $query,
        };
    }

    private static function requesterEmail(): Filter
    {
        return Filter::make('requester_email')
            ->label(__('support_panel.fields.requester_email'))
            ->schema([TextInput::make('value')->label(__('support_panel.fields.requester_email'))->maxLength(255)])
            ->query(fn (Builder $query, array $data): Builder => $query->when(
                filled($data['value'] ?? null),
                fn (Builder $q): Builder => $q->where('requester_email', 'like', '%'.addcslashes(mb_strtolower(trim($data['value'])), '%_\\').'%'),
            ))
            ->indicateUsing(fn (array $data): ?string => filled($data['value'] ?? null)
                ? __('support_panel.fields.requester_email').': '.$data['value']
                : null);
    }

    /** Verilen tarih sütunu için başlangıç/bitiş aralığı. */
    private static function dateRange(string $column, string $label): Filter
    {
        return Filter::make($column.'_range')
            ->label($label)
            ->schema([
                Grid::make(2)->schema([
                    DatePicker::make('from')->label(__('support_panel.filters.from'))->native(false),
                    DatePicker::make('until')->label(__('support_panel.filters.until'))->native(false),
                ]),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when(filled($data['from'] ?? null), fn (Builder $q): Builder => $q->where($column, '>=', Carbon::parse($data['from'])->startOfDay()))
                ->when(filled($data['until'] ?? null), fn (Builder $q): Builder => $q->where($column, '<=', Carbon::parse($data['until'])->endOfDay())))
            ->indicateUsing(function (array $data) use ($label): array {
                $indicators = [];

                if (filled($data['from'] ?? null)) {
                    $indicators[] = Indicator::make($label.' ≥ '.Carbon::parse($data['from'])->format(Locales::dateFormat()))->removeField('from');
                }

                if (filled($data['until'] ?? null)) {
                    $indicators[] = Indicator::make($label.' ≤ '.Carbon::parse($data['until'])->format(Locales::dateFormat()))->removeField('until');
                }

                return $indicators;
            });
    }
}
