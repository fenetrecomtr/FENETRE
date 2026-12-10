<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Müşterinin iletişim kişileri; en fazla bir kişi birincil olur. */
class ContactsRelationManager extends RelationManager
{
    protected static string $relationship = 'contacts';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('customers.contacts.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('customers.contacts.name'))->required()->maxLength(150),
            TextInput::make('job_title')->label(__('customers.contacts.job_title'))->maxLength(100),
            TextInput::make('email')->label(__('customers.fields.email'))->email()->maxLength(255),
            TextInput::make('phone')->label(__('customers.fields.phone'))->tel()->regex('/^\+?[0-9 ()\-.]{6,30}$/')->maxLength(30),
            Toggle::make('is_primary')->label(__('customers.contacts.is_primary')),
            Toggle::make('receives_billing')->label(__('customers.contacts.receives_billing')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label(__('customers.contacts.name'))->searchable(),
                TextColumn::make('job_title')->label(__('customers.contacts.job_title')),
                TextColumn::make('email')->label(__('customers.fields.email'))->copyable(),
                TextColumn::make('phone')->label(__('customers.fields.phone')),
                IconColumn::make('is_primary')->label(__('customers.contacts.is_primary'))->boolean(),
                IconColumn::make('receives_billing')->label(__('customers.contacts.receives_billing'))->boolean(),
            ])
            ->headerActions([CreateAction::make()->pluralModelLabel(__('customers.contacts.title'))
                ->modelLabel(__('customers.contacts.singular'))])
            ->recordActions([EditAction::make()->iconButton()->modelLabel(__('customers.contacts.singular')), DeleteAction::make()->iconButton()->modelLabel(__('customers.contacts.singular'))])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
