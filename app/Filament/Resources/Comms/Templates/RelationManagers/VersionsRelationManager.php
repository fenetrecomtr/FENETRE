<?php

namespace App\Filament\Resources\Comms\Templates\RelationManagers;

use App\Filament\Support\PanelUser;
use App\Models\Comms\CommsTemplate;
use App\Models\Comms\CommsTemplateVersion;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;

/**
 * Şablon sürüm geçmişi (salt okunur liste). "Bu Sürüme Dön" eski içeriği YENİ bir sürüm olarak geri yazar;
 * geçmiş hiçbir zaman değiştirilmez ya da silinmez.
 */
class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('comms_panel.templates.versions.title');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('version')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->leftJoin('users', 'users.id', '=', 'comms_template_versions.changed_by')
                ->select('comms_template_versions.*', 'users.name as author_name'))
            ->columns([
                TextColumn::make('version')->label(__('comms_panel.templates.versions.version'))->fontFamily(FontFamily::Mono)->sortable(),
                TextColumn::make('author_name')->label(__('comms_panel.templates.versions.author'))->placeholder(__('comms_panel.templates.versions.system')),
                TextColumn::make('change_note')->label(__('comms_panel.templates.versions.note'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : (Lang::has('comms_panel.templates.versions.notes.'.$state) ? __('comms_panel.templates.versions.notes.'.$state) : $state)),
                TextColumn::make('created_at')->label(__('comms_panel.templates.versions.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('version', 'desc')
            ->recordActions([
                Action::make('restore')
                    ->label(__('comms_panel.templates.versions.restore'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->visible(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->requiresConfirmation()
                    ->modalDescription(__('comms_panel.templates.versions.restore_description'))
                    ->action(function (CommsTemplateVersion $record): void {
                        $template = $this->getOwnerRecord();
                        Gate::authorize('update', $template);

                        $this->restoreVersion($template, $record);

                        $this->dispatch('refreshForm');
                        Notification::make()->success()->title(__('comms_panel.templates.versions.restored', ['version' => $record->version]))->send();
                    }),
            ]);
    }

    /** Eski sürümün içeriğini şablona yeni sürüm olarak yazar. */
    private function restoreVersion(Model $template, CommsTemplateVersion $version): void
    {
        if (! $template instanceof CommsTemplate) {
            return;
        }

        DB::transaction(function () use ($template, $version): void {
            $locked = CommsTemplate::query()->lockForUpdate()->findOrFail((int) $template->getKey());

            $locked->setTranslations('subject', (array) $version->subject);
            $locked->setTranslations('body', (array) $version->body);
            $locked->setTranslations('action_label', (array) $version->action_label);
            $locked->setTranslations('preheader', (array) $version->preheader);
            $locked->version++;
            $locked->customized_at = now();
            $locked->save();
            $locked->recordVersion(PanelUser::id(), 'restore');
        });
    }

    public function getTableDescription(): string|Htmlable|null
    {
        return __('comms_panel.templates.versions.description');
    }
}
