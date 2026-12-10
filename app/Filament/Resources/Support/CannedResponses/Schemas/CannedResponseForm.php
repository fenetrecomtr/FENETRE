<?php

namespace App\Filament\Resources\Support\CannedResponses\Schemas;

use App\Enums\Support\CannedResponseScope;
use App\Filament\Resources\Support\CannedResponses\CannedResponseRenderer;
use App\Filament\Resources\Support\CannedResponses\CannedResponseResource;
use App\Filament\Support\TranslatableForm;
use App\Models\Support\CannedResponse;
use App\Models\Support\SupportQueue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rules\Unique;

/** Hazır yanıt formu: 5 dilli başlık/gövde, kapsam, kuyruk sınırı ve örnek veriyle canlı önizleme. */
class CannedResponseForm
{
    /** Kısayol benzersizliğini kaydın sahibine daraltır: kişisel yanıtta oluşturan/sahip, paylaşılanda sahipsiz kayıtlar. */
    private static function scopeToOwner(Unique $rule, Get $get, ?CannedResponse $record): Unique
    {
        $personal = $record !== null
            ? $record->owner_id !== null
            : ! CannedResponseResource::canManageShared() || $get('scope') === CannedResponseScope::Personal->value;
        $ownerId = $record !== null ? $record->owner_id : auth()->id();

        return $personal ? $rule->where('owner_id', $ownerId) : $rule->whereNull('owner_id');
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('support_panel.canned.content'))->schema([
                TranslatableForm::tabs(
                    ['title' => 'text', 'body' => 'textarea'],
                    ['title' => __('support_panel.canned.title'), 'body' => __('support_panel.canned.body')],
                ),
                Text::make(__('support_panel.canned.placeholders_help', ['list' => collect(CannedResponseRenderer::PLACEHOLDERS)->map(fn (string $name): string => '{{'.$name.'}}')->implode(', ')])),
                Text::make(fn (Get $get): string => __('support_panel.canned.preview').': '.CannedResponseRenderer::preview((string) ($get('body.'.app()->getLocale()) ?: $get('body.'.config('locales.default'))))),
            ]),
            Section::make(__('support_panel.sections.general'))->columns(2)->schema([
                Select::make('scope')
                    ->label(__('support_panel.canned.scope'))
                    ->options(fn (): array => collect(CannedResponseScope::cases())
                        ->filter(fn (CannedResponseScope $scope): bool => $scope === CannedResponseScope::Personal || CannedResponseResource::canManageShared())
                        ->mapWithKeys(fn (CannedResponseScope $scope): array => [$scope->value => $scope->getLabel()])
                        ->all())
                    ->default(fn (): string => CannedResponseResource::canManageShared() ? CannedResponseScope::Shared->value : CannedResponseScope::Personal->value)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? Lang::string('support_panel.canned.scope_locked') : null)
                    ->required(),
                TextInput::make('shortcut')
                    ->label(__('support_panel.canned.shortcut'))
                    ->maxLength(40)
                    ->regex('/^[a-z0-9_-]+$/')
                    // Benzersizlik sahip kapsamındadır (veritabanı kısıtı `owner_id + shortcut`); silinmiş kayıtlar da sayılır,
                    // aksi hâlde aynı kısayol kayıtta kısıt hatasına (500) dönerdi.
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get, ?CannedResponse $record): Unique => self::scopeToOwner($rule, $get, $record))
                    ->helperText(__('support_panel.canned.shortcut_help')),
                Select::make('queue_id')
                    ->label(__('support_panel.canned.queue'))
                    ->options(fn (): array => SupportQueue::query()->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                    ->placeholder(__('support_panel.canned.all_queues')),
                Toggle::make('is_active')->label(__('support_panel.fields.active'))->default(true),
            ]),
        ]);
    }
}
