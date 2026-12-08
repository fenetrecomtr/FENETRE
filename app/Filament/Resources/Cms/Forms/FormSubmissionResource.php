<?php

namespace App\Filament\Resources\Cms\Forms;

use App\Enums\Cms\FormKey;
use App\Enums\Cms\SubmissionStatus;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Forms\Pages\ListFormSubmissions;
use App\Filament\Resources\Cms\Forms\Pages\ViewFormSubmission;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\FormSubmission;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Genel site formlarından gelen kayıtlar (iletişim, demo talebi). Kayıtlar siteden gelir, elle oluşturulmaz;
 * kişisel alanlar şifreli saklanır. Kişisel veriyi silme ve dışa aktarma ayrı, kritik izinlerdir.
 */
class FormSubmissionResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = FormSubmission::class;

    protected static string $labelGroup = 'forms';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?int $navigationSort = 90;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof FormSubmission ? (string) $record->name : '';
    }

    public static function getNavigationBadge(): ?string
    {
        $count = FormSubmission::query()->where('status', SubmissionStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('cms_panel.forms.sender'))->columns(2)->schema([
                TextEntry::make('name')->label(__('cms_panel.forms.name')),
                TextEntry::make('email')->label(__('cms_panel.forms.email'))->copyable(),
                TextEntry::make('phone')->label(__('cms_panel.forms.phone'))->placeholder('-'),
                TextEntry::make('company')->label(__('cms_panel.forms.company'))->placeholder('-'),
            ]),
            Section::make(__('cms_panel.forms.content'))->schema([
                TextEntry::make('subject')->label(__('cms_panel.forms.subject'))->placeholder('-'),
                TextEntry::make('message')->label(__('cms_panel.forms.message'))->prose()->columnSpanFull(),
                KeyValueEntry::make('payload')->label(__('cms_panel.forms.payload'))->visible(fn (FormSubmission $record): bool => filled($record->payload)),
            ]),
            Section::make(__('cms_panel.forms.meta'))->columns(3)->collapsed()->schema([
                TextEntry::make('public_id')->label(__('cms_panel.forms.reference'))->fontFamily('mono'),
                TextEntry::make('form_key')->label(__('cms_panel.forms.form'))->badge()->formatStateUsing(fn (FormKey $state): string => $state->label()),
                TextEntry::make('locale')->label(__('cms_panel.fields.language'))->formatStateUsing(fn (string $state): string => strtoupper($state)),
                TextEntry::make('status')->label(__('cms_panel.fields.status'))->badge()->formatStateUsing(fn (SubmissionStatus $state): string => $state->label()),
                TextEntry::make('spam_score')->label(__('cms_panel.forms.spam_score')),
                TextEntry::make('consent_version')->label(__('cms_panel.forms.consent_version')),
                TextEntry::make('consented_at')->label(__('cms_panel.forms.consented_at'))->dateTime(),
                TextEntry::make('created_at')->label(__('cms_panel.fields.created_at'))->dateTime(),
                TextEntry::make('handler.name')->label(__('cms_panel.forms.handled_by'))->placeholder('-'),
                TextEntry::make('user_agent')->label(__('cms_panel.forms.user_agent'))->placeholder('-')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('cms_panel.fields.created_at'))->dateTime()->sortable(),
                TextColumn::make('form_key')->label(__('cms_panel.forms.form'))->badge()->formatStateUsing(fn (FormKey $state): string => $state->label()),
                TextColumn::make('name')->label(__('cms_panel.forms.name'))->limit(40),
                TextColumn::make('email')
                    ->label(__('cms_panel.forms.email'))
                    ->limit(40)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('email_hash', FormSubmission::digest($search)))
                    ->tooltip(__('cms_panel.forms.search_hint')),
                TextColumn::make('company')->label(__('cms_panel.forms.company'))->limit(30)->placeholder('-')->toggleable(),
                TextColumn::make('locale')->label(__('cms_panel.fields.language'))->formatStateUsing(fn (string $state): string => strtoupper($state))->toggleable(),
                TextColumn::make('status')->label(__('cms_panel.fields.status'))->badge()
                    ->color(fn (SubmissionStatus $state): string => match ($state) {
                        SubmissionStatus::New => 'warning',
                        SubmissionStatus::Replied => 'success',
                        SubmissionStatus::Spam => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (SubmissionStatus $state): string => $state->label()),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('form_key')->label(__('cms_panel.forms.form'))->options(collect(FormKey::cases())->mapWithKeys(fn (FormKey $key): array => [$key->value => $key->label()])->all()),
                SelectFilter::make('status')->label(__('cms_panel.fields.status'))->options(collect(SubmissionStatus::cases())->mapWithKeys(fn (SubmissionStatus $status): array => [$status->value => $status->label()])->all()),
                Filter::make('created')
                    ->label(__('cms_panel.forms.date_range'))
                    ->schema([
                        DatePicker::make('from')->label(__('cms_panel.forms.from')),
                        DatePicker::make('until')->label(__('cms_panel.forms.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormSubmissions::route('/'),
            'view' => ViewFormSubmission::route('/{record}'),
        ];
    }
}
