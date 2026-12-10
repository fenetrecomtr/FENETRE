<?php

namespace App\Filament\Resources\Support\Tickets\Actions;

use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Filament\Resources\Support\Tickets\Pages\ViewTicket;
use App\Filament\Resources\Support\Tickets\TicketOperation;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Filament\Support\PanelUser;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Installation;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportTag;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\AssignmentEngine;
use App\Services\Support\EligibleMember;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\TicketActivity;
use App\Services\Support\TicketMergeService;
use App\Services\Support\TicketPrivacyService;
use App\Services\Support\TicketService;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Talep ekranının başlık eylemleri. Eylemler ince katmandır: iş kuralları `TicketService` ve
 * `TicketMergeService` içindedir. Her eylem iki kez korunur: arayüzde `authorize`/`visible`, gövdede `Gate::authorize`
 * (gizli bir eylemin Livewire ile doğrudan çağrılması da reddedilir).
 */
final class TicketRecordActions
{
    /** @return list<Action|ActionGroup> */
    public static function all(): array
    {
        return [
            self::assign(),
            self::statusGroup(),
            ActionGroup::make([
                self::changePriority(),
                self::move(),
                self::editTags(),
                self::addFollower(),
                self::linkCustomer(),
                self::merge(),
                self::revokeLinks(),
                self::anonymize(),
                self::toggleSpam(),
                self::delete(),
                self::restore(),
            ])->label(__('support_panel.actions.more'))->icon(Heroicon::OutlinedEllipsisHorizontal)->button()->color('gray'),
        ];
    }

    private static function assign(): Action
    {
        return Action::make('assign')
            ->label(__('support_panel.actions.assign'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('gray')
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->isOpenState() && Gate::allows('assign', $record))
            ->fillForm(fn (Ticket $record): array => ['assignee_id' => $record->assignee_id])
            ->schema(fn (Ticket $record): array => [
                Select::make('assignee_id')
                    ->label(__('support_panel.fields.assignee'))
                    ->options(fn (): array => self::assignableUsers($record))
                    ->searchable()
                    ->placeholder(__('support_panel.fields.unassigned')),
            ])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('assign', $record);
                $assignee = filled($data['assignee_id'] ?? null) ? User::query()->findOrFail((int) $data['assignee_id']) : null;

                TicketOperation::run(fn () => app(TicketService::class)->assign($record, $assignee, PanelUser::find()), __('support_panel.notifications.assigned'));
                $livewire->refreshTicket();
            });
    }

    private static function statusGroup(): ActionGroup
    {
        return ActionGroup::make([
            self::transition('mark_pending', TicketStatus::Pending, Heroicon::OutlinedClock),
            self::transition('hold', TicketStatus::OnHold, Heroicon::OutlinedPause),
            self::transition('resolve', TicketStatus::Resolved, Heroicon::OutlinedCheckCircle),
            self::transition('reopen', TicketStatus::Open, Heroicon::OutlinedArrowUturnLeft),
            self::transition('close', TicketStatus::Closed, Heroicon::OutlinedLockClosed),
        ])->label(__('support_panel.actions.status'))->icon(Heroicon::OutlinedArrowPath)->button()->color('gray');
    }

    private static function transition(string $name, TicketStatus $target, Heroicon $icon): Action
    {
        return Action::make($name)
            ->label(__("support_panel.actions.{$name}"))
            ->icon($icon)
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->canTransitionTo($target) && Gate::allows('update', $record))
            ->requiresConfirmation($target === TicketStatus::Closed)
            ->action(function (Ticket $record, ViewTicket $livewire) use ($target): void {
                Gate::authorize('update', $record);
                $service = app(TicketService::class);

                TicketOperation::run(
                    fn () => $target === TicketStatus::Resolved
                        ? $service->resolve($record, PanelUser::find())
                        : $service->changeStatus($record, $target, PanelUser::find()),
                    __('support_panel.notifications.status_changed'),
                );
                $livewire->refreshTicket();
            });
    }

    private static function changePriority(): Action
    {
        return Action::make('changePriority')
            ->label(__('support_panel.actions.change_priority'))
            ->icon(Heroicon::OutlinedFlag)
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->isOpenState() && Gate::allows('update', $record))
            ->fillForm(fn (Ticket $record): array => ['priority' => $record->priority->value])
            ->schema([Select::make('priority')->label(__('support_panel.fields.priority'))->options(TicketPriority::class)->required()])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('update', $record);

                TicketOperation::run(fn () => app(TicketService::class)->changePriority($record, TicketPriority::from(TicketOperation::value($data['priority'])), PanelUser::find()), __('support_panel.notifications.priority_changed'));
                $livewire->refreshTicket();
            });
    }

    private static function move(): Action
    {
        return Action::make('move')
            ->label(__('support_panel.actions.move'))
            ->icon(Heroicon::OutlinedQueueList)
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->isOpenState() && Gate::allows('assign', $record))
            ->fillForm(fn (Ticket $record): array => ['queue_id' => $record->queue_id, 'category_id' => $record->category_id])
            ->schema([
                Select::make('queue_id')
                    ->label(__('support_panel.fields.queue'))
                    ->options(fn (): array => SupportQueue::query()->where('is_active', true)->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                    ->required(),
                Select::make('category_id')
                    ->label(__('support_panel.fields.category'))
                    ->options(fn (): array => SupportCategory::query()->where('is_active', true)->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                    ->placeholder('—'),
            ])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('assign', $record);
                $service = app(TicketService::class);

                TicketOperation::run(function () use ($service, $record, $data): void {
                    $service->moveToQueue($record, SupportQueue::query()->findOrFail((int) $data['queue_id']), PanelUser::find());
                    $service->setCategory($record, filled($data['category_id'] ?? null) ? SupportCategory::query()->find((int) $data['category_id']) : null, PanelUser::find());
                }, __('support_panel.notifications.moved'));
                $livewire->refreshTicket();
            });
    }

    private static function editTags(): Action
    {
        return Action::make('editTags')
            ->label(__('support_panel.actions.edit_tags'))
            ->icon(Heroicon::OutlinedTag)
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->isOpenState() && Gate::allows('update', $record))
            ->fillForm(fn (Ticket $record): array => ['tags' => $record->tags->pluck('name')->all()])
            ->schema([
                TagsInput::make('tags')
                    ->label(__('support_panel.fields.tags'))
                    ->suggestions(fn (): array => SupportTag::query()->orderBy('name')->limit(100)->pluck('name')->all())
                    ->nestedRecursiveRules(['string', 'max:50']),
            ])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('update', $record);

                TicketOperation::run(fn () => app(TicketService::class)->syncTags($record, $data['tags'] ?? [], PanelUser::find()), __('support_panel.notifications.saved'));
                $livewire->refreshTicket();
            });
    }

    private static function addFollower(): Action
    {
        return Action::make('addFollower')
            ->label(__('support_panel.actions.add_follower'))
            ->icon(Heroicon::OutlinedEye)
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->isOpenState() && Gate::allows('update', $record))
            ->schema([
                Select::make('user_id')
                    ->label(__('support_panel.fields.follower_user'))
                    ->options(fn (): array => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->live()
                    ->requiredWithout('email'),
                TextInput::make('email')
                    ->label(__('support_panel.fields.follower_email'))
                    ->email()
                    ->maxLength(255)
                    ->requiredWithout('user_id')
                    ->hidden(fn (Get $get): bool => filled($get('user_id'))),
            ])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('update', $record);
                $service = app(TicketService::class);

                TicketOperation::run(function () use ($service, $record, $data): void {
                    filled($data['user_id'] ?? null)
                        ? $service->addFollowerUser($record, User::query()->findOrFail((int) $data['user_id']))
                        : $service->addFollowerEmail($record, $data['email']);
                }, __('support_panel.notifications.saved'));
                $livewire->refreshTicket();
            });
    }

    private static function linkCustomer(): Action
    {
        return Action::make('linkCustomer')
            ->label(__('support_panel.actions.link_customer'))
            ->icon(Heroicon::OutlinedLink)
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->isOpenState() && Gate::allows('update', $record))
            ->fillForm(fn (Ticket $record): array => ['customer_id' => $record->customer_id, 'contact_id' => $record->contact_id, 'installation_id' => $record->installation_id])
            ->schema([
                Select::make('customer_id')
                    ->label(__('support_panel.fields.customer'))
                    ->searchable()
                    ->live()
                    ->getSearchResultsUsing(fn (string $search): array => Customer::query()
                        ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                        ->limit(50)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find((int) $value)?->name),
                Select::make('contact_id')
                    ->label(__('support_panel.fields.contact'))
                    ->options(fn (Get $get): array => filled($get('customer_id')) ? CustomerContact::query()->where('customer_id', $get('customer_id'))->pluck('name', 'id')->all() : [])
                    ->placeholder('—'),
                Select::make('installation_id')
                    ->label(__('support_panel.fields.installation'))
                    ->options(fn (Get $get): array => filled($get('customer_id')) ? Installation::query()->where('customer_id', $get('customer_id'))->pluck('label', 'id')->all() : [])
                    ->placeholder('—'),
            ])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('update', $record);
                $customer = filled($data['customer_id'] ?? null) ? Customer::query()->find((int) $data['customer_id']) : null;

                TicketOperation::run(fn () => app(TicketService::class)->linkCustomer(
                    $record,
                    $customer,
                    filled($data['contact_id'] ?? null) ? CustomerContact::query()->find((int) $data['contact_id']) : null,
                    filled($data['installation_id'] ?? null) ? Installation::query()->find((int) $data['installation_id']) : null,
                    PanelUser::find(),
                ), __('support_panel.notifications.saved'));
                $livewire->refreshTicket();
            });
    }

    private static function merge(): Action
    {
        return Action::make('merge')
            ->label(__('support_panel.actions.merge'))
            ->icon(Heroicon::OutlinedArrowsPointingIn)
            ->color('warning')
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && $record->status->isOpenState() && Gate::allows('merge', $record))
            ->modalDescription(__('support_panel.merge.description'))
            ->schema(fn (Ticket $record): array => [
                Select::make('target_id')
                    ->label(__('support_panel.merge.target'))
                    ->searchable()
                    ->required()
                    ->getSearchResultsUsing(fn (string $search): array => Ticket::query()
                        ->open()
                        ->whereKeyNot($record->getKey())
                        ->where(fn ($query) => $query
                            ->where('ticket_no', 'like', '%'.addcslashes($search, '%_\\').'%')
                            ->orWhere('subject', 'like', '%'.addcslashes($search, '%_\\').'%'))
                        ->limit(20)
                        ->get()
                        ->mapWithKeys(fn (Ticket $ticket): array => [$ticket->getKey() => $ticket->ticket_no.' — '.$ticket->subject])
                        ->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Ticket::query()->find((int) $value)?->ticket_no),
                Toggle::make('confirm_different_requester')->label(__('support_panel.merge.confirm_different_requester')),
            ])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('merge', $record);
                $target = Ticket::query()->findOrFail((int) $data['target_id']);

                $merged = false;
                TicketOperation::run(function () use ($record, $target, $data, &$merged): void {
                    app(TicketMergeService::class)->merge($record, $target, PanelUser::find(), (bool) ($data['confirm_different_requester'] ?? false));
                    $merged = true;
                }, __('support_panel.notifications.merged'));

                if ($merged) {
                    $livewire->redirect(TicketResource::getUrl('view', ['record' => $target]));

                    return;
                }

                $livewire->refreshTicket();
            });
    }

    /** Müşteriye gönderilmiş tüm takip bağlantılarını anında geçersiz kılar (sızan bağlantıya karşı). */
    private static function revokeLinks(): Action
    {
        return Action::make('revokeLinks')
            ->label(__('support_panel.actions.revoke_links'))
            ->icon(Heroicon::OutlinedLinkSlash)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('support_panel.actions.revoke_links_help'))
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && Gate::allows('update', $record))
            ->action(function (Ticket $record, ViewTicket $livewire): void {
                Gate::authorize('update', $record);

                TicketOperation::run(function () use ($record): void {
                    $count = app(AccessTokenService::class)->revokeForTicket($record);
                    TicketActivity::record($record, 'links_revoked', PanelUser::find(), ['count' => $count]);
                }, __('support_panel.notifications.links_revoked'));
                $livewire->refreshTicket();
            });
    }

    /** KVKK/GDPR: kişisel veriyi geri döndürülemez biçimde temizler (parola yeniden doğrulaması ister). */
    private static function anonymize(): Action
    {
        return Action::make('anonymize')
            ->label(__('support_panel.actions.anonymize'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('support_panel.actions.anonymize_help'))
            ->visible(fn (Ticket $record): bool => $record->anonymized_at === null && ! $record->status->isOpenState() && Gate::allows('anonymize', $record))
            ->schema([
                Toggle::make('all_requester_tickets')->label(__('support_panel.actions.anonymize_all')),
                ...SudoMode::fields(),
            ])
            ->action(function (Ticket $record, array $data, ViewTicket $livewire): void {
                Gate::authorize('anonymize', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                $privacy = app(TicketPrivacyService::class);
                $email = $record->requester_email;

                TicketOperation::run(function () use ($privacy, $record, $data, $email): void {
                    $privacy->anonymize($record, PanelUser::find());

                    if (! empty($data['all_requester_tickets'])) {
                        $privacy->anonymizeRequester($email, PanelUser::find());
                    }
                }, __('support_panel.notifications.anonymized'));
                $livewire->refreshTicket();
            });
    }

    private static function toggleSpam(): Action
    {
        return Action::make('toggleSpam')
            ->label(fn (Ticket $record): string => $record->is_spam ? __('support_panel.actions.unmark_spam') : __('support_panel.actions.mark_spam'))
            ->icon(Heroicon::OutlinedShieldExclamation)
            ->color('danger')
            ->visible(fn (Ticket $record): bool => ! $record->trashed() && Gate::allows('update', $record))
            ->action(function (Ticket $record, ViewTicket $livewire): void {
                Gate::authorize('update', $record);
                $service = app(TicketService::class);

                TicketOperation::run(
                    fn () => $record->is_spam ? $service->unmarkSpam($record, PanelUser::find()) : $service->markSpam($record, PanelUser::find()),
                    __('support_panel.notifications.saved'),
                );
                $livewire->refreshTicket();
            });
    }

    private static function delete(): Action
    {
        return Action::make('softDelete')
            ->label(__('support_panel.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (Ticket $record): bool => Gate::allows('delete', $record))
            ->action(function (Ticket $record, ViewTicket $livewire): void {
                Gate::authorize('delete', $record);

                if (TicketOperation::run(fn () => app(TicketService::class)->softDelete($record, PanelUser::find()), __('support_panel.notifications.deleted'))) {
                    $livewire->redirect(TicketResource::getUrl('index'));

                    return;
                }

                $livewire->refreshTicket();
            });
    }

    private static function restore(): Action
    {
        return Action::make('restoreTicket')
            ->label(__('support_panel.actions.restore'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->visible(fn (Ticket $record): bool => Gate::allows('restore', $record))
            ->action(function (Ticket $record, ViewTicket $livewire): void {
                Gate::authorize('restore', $record);

                TicketOperation::run(fn () => app(TicketService::class)->restore($record, PanelUser::find()), __('support_panel.notifications.restored'));
                $livewire->refreshTicket();
            });
    }

    /**
     * Atanabilecek kullanıcılar: talebin kuyruğunun uygun üyeleri ve (varsa) şu anki atanan.
     *
     * @return array<int|string, string>
     */
    private static function assignableUsers(Ticket $ticket): array
    {
        $options = app(AssignmentEngine::class)->eligibleMembers($ticket->queue)
            ->mapWithKeys(fn (EligibleMember $member): array => [$member->userId => $member->user->name])
            ->all();

        if ($ticket->assignee !== null) {
            $options[$ticket->assignee_id] = $ticket->assignee->name;
        }

        return $options;
    }
}
