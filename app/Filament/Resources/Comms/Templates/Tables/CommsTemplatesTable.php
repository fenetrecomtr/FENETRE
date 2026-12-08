<?php

namespace App\Filament\Resources\Comms\Templates\Tables;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationEvent;
use App\Filament\Resources\Comms\Support\EventLookup;
use App\Filament\Resources\Comms\Templates\Actions\TemplateActions;
use App\Models\Comms\CommsTemplate;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** Şablon listesi: olay, kanal, kategori, durum ve sürüm; yetkili kullanıcı için tek tıkla etkin/pasif. */
class CommsTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event')->label(__('comms_panel.templates.fields.event'))
                    ->formatStateUsing(fn (NotificationEvent $state): string => $state->label())
                    ->description(fn (CommsTemplate $record): string => $record->event->value)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereIn('event', EventLookup::matching($search)))
                    ->sortable(),
                TextColumn::make('channel')->label(__('comms_panel.templates.fields.channel'))
                    ->badge()
                    ->formatStateUsing(fn (MessageChannel $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('category')->label(__('comms_panel.templates.fields.category'))
                    ->state(fn (CommsTemplate $record): string => $record->event->spec()->category->label())
                    ->badge()
                    ->color('gray'),
                ToggleColumn::make('is_active')->label(__('comms_panel.templates.fields.is_active'))
                    ->disabled(fn (CommsTemplate $record): bool => ! Gate::allows('update', $record))
                    ->sortable(),
                TextColumn::make('status')->label(__('comms_panel.templates.fields.status'))
                    ->state(fn (CommsTemplate $record): string => $record->isDefault() ? 'default' : 'customized')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('comms_panel.templates.status.'.$state))
                    ->color(fn (string $state): string => $state === 'default' ? 'gray' : 'info'),
                TextColumn::make('version')->label(__('comms_panel.templates.fields.version'))->fontFamily(FontFamily::Mono)->sortable(),
                TextColumn::make('updated_at')->label(__('comms_panel.templates.fields.updated_at'))->since()->sortable(),
            ])
            ->defaultSort('event')
            ->filters([
                SelectFilter::make('channel')
                    ->label(__('comms_panel.templates.fields.channel'))
                    ->options(self::channelOptions()),
                SelectFilter::make('category')
                    ->label(__('comms_panel.templates.fields.category'))
                    ->options(EventLookup::categoryOptions())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('event', EventLookup::inCategory(NotificationCategory::from($data['value'])))
                        : $query),
                TernaryFilter::make('customized')
                    ->label(__('comms_panel.templates.filters.customized'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('customized_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('customized_at'),
                    ),
                TernaryFilter::make('is_active')->label(__('comms_panel.templates.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([TemplateActions::preview(), TemplateActions::testSend(), TemplateActions::reset()]),
            ]);
    }

    /** @return array<string, string> */
    private static function channelOptions(): array
    {
        return [
            MessageChannel::Mail->value => MessageChannel::Mail->label(),
            MessageChannel::Sms->value => MessageChannel::Sms->label(),
            MessageChannel::Database->value => MessageChannel::Database->label(),
        ];
    }
}
