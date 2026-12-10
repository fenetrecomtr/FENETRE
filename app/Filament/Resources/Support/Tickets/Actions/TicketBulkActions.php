<?php

namespace App\Filament\Resources\Support\Tickets\Actions;

use App\Auth\Permission;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Filament\Resources\Support\Tickets\TicketOperation;
use App\Filament\Support\PanelUser;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\TicketService;
use Closure;
use DomainException;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Talep listesindeki toplu eylemler. Her eylem seçilen taleplerin her biri için `TicketService` çağırır;
 * böylece durum makinesi, SLA ve bildirimler tek tek talepte olduğu gibi işler. Bir talepte hata olması
 * diğerlerini durdurmaz: sonuç özeti (başarılı/atlanan) bildirim olarak gösterilir.
 */
final class TicketBulkActions
{
    /** Tek seferde işlenebilecek en çok talep. */
    public const LIMIT = 200;

    /** @return list<BulkActionGroup> */
    public static function make(): array
    {
        return [
            BulkActionGroup::make([
                self::assign(),
                self::changeStatus(),
                self::changePriority(),
                self::moveToQueue(),
                self::addTags(),
                self::markSpam(),
            ]),
        ];
    }

    private static function assign(): BulkAction
    {
        return BulkAction::make('assign')
            ->label(__('support_panel.actions.assign'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->authorizeIndividualRecords('assign')
            ->schema([
                Select::make('assignee_id')
                    ->label(__('support_panel.fields.assignee'))
                    ->options(fn (): array => User::query()->where('is_active', true)->orderBy('name')->get()
                        ->filter(fn (User $user): bool => $user->hasPermission(Permission::TicketsUpdate))
                        ->pluck('name', 'id')->all())
                    ->searchable()
                    ->placeholder(__('support_panel.fields.unassigned')),
            ])
            ->action(function (Collection $records, array $data): void {
                // Hedef kullanıcı döngüden önce bir kez çözülür; bulunamazsa iş başlamadan tek hata gösterilir.
                $assignee = filled($data['assignee_id'] ?? null) ? User::query()->find((int) $data['assignee_id']) : null;

                if (filled($data['assignee_id'] ?? null) && $assignee === null) {
                    Notification::make()->danger()->title(__('support_panel.bulk.target_missing'))->send();

                    return;
                }

                self::each($records, fn (Ticket $ticket, User $actor) => app(TicketService::class)->assign($ticket, $assignee, $actor));
            });
    }

    private static function changeStatus(): BulkAction
    {
        return BulkAction::make('changeStatus')
            ->label(__('support_panel.actions.change_status'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorizeIndividualRecords('update')
            ->schema([
                Select::make('status')
                    ->label(__('support_panel.fields.status'))
                    ->options(collect(TicketStatus::cases())->reject(fn (TicketStatus $status): bool => $status === TicketStatus::Merged || $status === TicketStatus::New)
                        ->mapWithKeys(fn (TicketStatus $status): array => [$status->value => $status->getLabel()])->all())
                    ->required(),
            ])
            ->action(fn (Collection $records, array $data) => self::each($records, function (Ticket $ticket, User $actor) use ($data): void {
                $service = app(TicketService::class);
                $target = TicketStatus::from(TicketOperation::value($data['status']));

                $target === TicketStatus::Resolved ? $service->resolve($ticket, $actor) : $service->changeStatus($ticket, $target, $actor);
            }));
    }

    private static function changePriority(): BulkAction
    {
        return BulkAction::make('changePriority')
            ->label(__('support_panel.actions.change_priority'))
            ->icon(Heroicon::OutlinedFlag)
            ->authorizeIndividualRecords('update')
            ->schema([Select::make('priority')->label(__('support_panel.fields.priority'))->options(TicketPriority::class)->required()])
            ->action(fn (Collection $records, array $data) => self::each($records, fn (Ticket $ticket, User $actor) => app(TicketService::class)
                ->changePriority($ticket, TicketPriority::from(TicketOperation::value($data['priority'])), $actor)));
    }

    private static function moveToQueue(): BulkAction
    {
        return BulkAction::make('moveToQueue')
            ->label(__('support_panel.actions.move_to_queue'))
            ->icon(Heroicon::OutlinedQueueList)
            ->authorizeIndividualRecords('assign')
            ->schema([
                Select::make('queue_id')
                    ->label(__('support_panel.fields.queue'))
                    ->options(fn (): array => SupportQueue::query()->where('is_active', true)->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): void {
                $queue = SupportQueue::query()->find((int) $data['queue_id']);

                if ($queue === null) {
                    Notification::make()->danger()->title(__('support_panel.bulk.target_missing'))->send();

                    return;
                }

                self::each($records, fn (Ticket $ticket, User $actor) => app(TicketService::class)->moveToQueue($ticket, $queue, $actor));
            });
    }

    private static function addTags(): BulkAction
    {
        return BulkAction::make('addTags')
            ->label(__('support_panel.actions.add_tags'))
            ->icon(Heroicon::OutlinedTag)
            ->authorizeIndividualRecords('update')
            ->schema([TagsInput::make('tags')->label(__('support_panel.fields.tags'))->required()->nestedRecursiveRules(['string', 'max:50'])])
            // Etiketler sınır denetiminden sonra, talep başına yüklenir (sınır aşılırsa gereksiz sorgu atılmaz).
            ->action(fn (Collection $records, array $data) => self::each($records, fn (Ticket $ticket, User $actor) => app(TicketService::class)
                ->syncTags($ticket, array_values([...$ticket->loadMissing('tags')->tags->pluck('name')->all(), ...$data['tags']]), $actor)));
    }

    private static function markSpam(): BulkAction
    {
        return BulkAction::make('markSpam')
            ->label(__('support_panel.actions.mark_spam'))
            ->icon(Heroicon::OutlinedShieldExclamation)
            ->color('danger')
            ->requiresConfirmation()
            ->authorizeIndividualRecords('update')
            ->action(fn (Collection $records) => self::each($records, fn (Ticket $ticket, User $actor) => app(TicketService::class)->markSpam($ticket, $actor)));
    }

    /**
     * İşlemi seçilen her talepte çalıştırır; sınır aşılırsa hiçbir şey yapmaz. Servisin reddettiği
     * talepler (kilitli, uygun olmayan atanan vb.) atlanır ve sayılır.
     *
     * @param  Collection<int, Ticket>  $records
     * @param  Closure(Ticket, User): mixed  $operation
     */
    private static function each(Collection $records, Closure $operation): void
    {
        if ($records->count() > self::LIMIT) {
            Notification::make()->danger()->title(__('support_panel.bulk.too_many', ['max' => self::LIMIT]))->send();

            return;
        }

        $actor = PanelUser::find();
        $done = 0;
        $skipped = 0;

        foreach ($records as $ticket) {
            try {
                $operation($ticket, $actor);
                $done++;
            } catch (DomainException) {
                $skipped++;
            }
        }

        Notification::make()
            ->title(__('support_panel.bulk.result', ['done' => $done, 'skipped' => $skipped]))
            ->color($skipped > 0 ? 'warning' : 'success')
            ->send();
    }
}
