<?php

namespace App\Filament\Resources\Support\Queues\RelationManagers;

use App\Auth\Permission;
use App\Auth\RolePermissions;
use App\Enums\UserRole;
use App\Filament\Support\PanelUser;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportQueueMember;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Kuyruğun üyeleri: yalnız etkin ve talep yönetme izni olan kullanıcılar eklenebilir; her üyenin
 * müsaitlik durumu ve eşzamanlı açık talep üst sınırı atama motorunu belirler.
 */
class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    private function queue(): SupportQueue
    {
        /** @var SupportQueue $queue */
        $queue = $this->getOwnerRecord();

        return $queue;
    }

    /** Üyeliğin ara tablo kaydı (müsaitlik, açık talep sınırı). */
    private static function pivot(User $member): SupportQueueMember
    {
        /** @var SupportQueueMember $pivot */
        $pivot = $member->getRelation('pivot');

        return $pivot;
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('support_panel.queues.members');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return PanelUser::find()?->hasPermission(Permission::SupportQueuesView) ?? false;
    }

    /** Üye ekleme/çıkarma yalnız kuyruk yönetim izniyle; görüntüleme izni salt-okunur tablo gösterir. */
    public function isReadOnly(): bool
    {
        return ! (PanelUser::find()?->hasPermission(Permission::SupportQueuesManage) ?? false);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable(),
                TextColumn::make('email')->label(__('support_panel.fields.email')),
                IconColumn::make('is_available')->label(__('support_panel.queues.available'))->state(fn (User $record): bool => (bool) self::pivot($record)->is_available)->boolean(),
                TextColumn::make('max_open')->label(__('support_panel.queues.max_open'))->state(fn (User $record): ?int => self::pivot($record)->max_open_tickets)->placeholder(__('support_panel.queues.unlimited')),
            ])
            ->headerActions([
                // Kullanıcı modelinde ters ilişki bulunmadığından AttachAction yerine açık bir eylem kullanılır.
                Action::make('addMember')
                    ->label(__('support_panel.queues.add_member'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (): bool => ! $this->isReadOnly())
                    ->schema([
                        Select::make('recordId')
                            ->label(__('support_panel.queues.members'))
                            ->options(fn (): array => User::query()
                                ->where('is_active', true)
                                ->whereIn('role', self::agentRoles())
                                ->whereNotIn('id', $this->queue()->members()->select('users.id'))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                        Toggle::make('is_available')->label(__('support_panel.queues.available'))->default(true),
                        TextInput::make('max_open_tickets')->label(__('support_panel.queues.max_open'))->numeric()->integer()->minValue(1)->maxValue(65535)->helperText(__('support_panel.queues.max_open_help')),
                    ])
                    ->action(function (array $data): void {
                        // Salt-okunur kapı eylem gövdesinde de uygulanır (Livewire çağrısı görünürlüğü atlayamaz).
                        abort_if($this->isReadOnly(), 403);

                        $queue = $this->queue();
                        $queue->members()->syncWithoutDetaching([
                            (int) $data['recordId'] => [
                                'is_available' => (bool) $data['is_available'],
                                'max_open_tickets' => filled($data['max_open_tickets'] ?? null) ? (int) $data['max_open_tickets'] : null,
                            ],
                        ]);
                    }),
            ])
            ->recordActions([
                Action::make('editMembership')
                    ->label(__('support_panel.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->visible(fn (): bool => ! $this->isReadOnly())
                    ->fillForm(fn (User $record): array => ['is_available' => (bool) self::pivot($record)->is_available, 'max_open_tickets' => self::pivot($record)->max_open_tickets])
                    ->schema([
                        Toggle::make('is_available')->label(__('support_panel.queues.available')),
                        TextInput::make('max_open_tickets')->label(__('support_panel.queues.max_open'))->numeric()->integer()->minValue(1)->maxValue(65535),
                    ])
                    ->action(function (User $record, array $data): void {
                        abort_if($this->isReadOnly(), 403);

                        $queue = $this->queue();
                        $queue->members()->updateExistingPivot($record->getKey(), [
                            'is_available' => (bool) $data['is_available'],
                            'max_open_tickets' => filled($data['max_open_tickets'] ?? null) ? (int) $data['max_open_tickets'] : null,
                        ]);
                    }),
                DetachAction::make()->iconButton(),
            ])
            ->toolbarActions([DetachBulkAction::make()]);
    }

    /** @return list<string> Talep yönetme iznini veren roller. */
    private static function agentRoles(): array
    {
        return array_values(collect(UserRole::cases())
            ->filter(fn (UserRole $role): bool => RolePermissions::allows($role, Permission::TicketsUpdate))
            ->map(fn (UserRole $role): string => $role->value)
            ->all());
    }
}
