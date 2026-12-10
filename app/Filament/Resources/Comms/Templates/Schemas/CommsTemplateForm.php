<?php

namespace App\Filament\Resources\Comms\Templates\Schemas;

use App\Enums\Comms\MessageChannel;
use App\Models\Comms\CommsTemplate;
use App\Services\Comms\Panel\TemplatePreviewer;
use App\Services\Comms\TemplateRenderer;
use App\Services\Comms\Transport\SmsSegments;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

/**
 * Şablon düzenleme formu: her dil için bir sekme (konu, ön izleme metni, gövde, düğme etiketi) ve yan panelde değişken rehberi.
 *
 * Güvenlik: gövde Markdown'dır; çizimde satır içi HTML kapalıdır ve çıktı temizleyiciden geçer (`TemplateRenderer`).
 * Metindeki `{{ değişken }}` ifadeleri olayın beyaz listesiyle doğrulanır; Blade/PHP çalıştırılmaz.
 */
class CommsTemplateForm
{
    private const SUBJECT_MAX = 200;

    private const BODY_MAX = 10000;

    private const SMS_BODY_MAX = 1000;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 3])->columnSpanFull()->schema([
                Section::make(__('comms_panel.templates.sections.content'))
                    ->columnSpan(['xl' => 2])
                    ->schema([
                        self::localeTabs(),
                        Toggle::make('is_active')
                            ->label(__('comms_panel.templates.fields.is_active'))
                            ->disabled(fn (?CommsTemplate $record): bool => $record?->mustStayActive() === true)
                            ->dehydrated(fn (?CommsTemplate $record): bool => $record?->mustStayActive() !== true),
                        Hidden::make('version'),
                    ]),
                Section::make(__('comms_panel.templates.sections.variables'))
                    ->description(__('comms_panel.templates.variables.hint'))
                    ->columnSpan(['xl' => 1])
                    ->schema([
                        View::make('filament.comms.template-variables')
                            ->viewData(fn (?CommsTemplate $record): array => [
                                'variables' => $record instanceof CommsTemplate ? self::variableTokens($record) : [],
                            ]),
                    ]),
            ]),
        ]);
    }

    /** Her desteklenen dil için bir sekme; kaynak dilde gövde zorunludur. */
    private static function localeTabs(): Tabs
    {
        $tabs = [];

        foreach (config('locales.supported') as $locale => $language) {
            $tabs[] = Tab::make($language)->schema([
                TextInput::make("subject.{$locale}")
                    ->label(__('comms_panel.templates.fields.subject'))
                    ->maxLength(self::SUBJECT_MAX)
                    ->visible(fn (?CommsTemplate $record): bool => $record?->channel !== MessageChannel::Sms)
                    ->rule(self::variablesRule()),
                TextInput::make("preheader.{$locale}")
                    ->label(__('comms_panel.templates.fields.preheader'))
                    ->maxLength(self::SUBJECT_MAX)
                    ->visible(fn (?CommsTemplate $record): bool => $record?->channel === MessageChannel::Mail)
                    ->rule(self::variablesRule()),
                ...self::body($locale),
                TextInput::make("action_label.{$locale}")
                    ->label(__('comms_panel.templates.fields.action_label'))
                    ->maxLength(60)
                    ->visible(fn (?CommsTemplate $record): bool => $record?->event->spec()->action !== null)
                    ->rule(self::variablesRule()),
            ]);
        }

        return Tabs::make('locales')->tabs($tabs);
    }

    /**
     * Gövde alanı: e-postada Markdown düzenleyici, diğer kanallarda metin kutusu (SMS'te parça sayacıyla).
     * İkisi aynı duruma bağlıdır; kanala göre yalnız biri görünür.
     *
     * @return list<Textarea|MarkdownEditor>
     */
    private static function body(string $locale): array
    {
        $required = $locale === config('locales.source');

        return [
            MarkdownEditor::make("body.{$locale}")
                ->label(__('comms_panel.templates.fields.body'))
                ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList', 'blockquote'], ['undo', 'redo']])
                ->required($required)
                ->maxLength(self::BODY_MAX)
                ->rule(self::variablesRule())
                ->visible(fn (?CommsTemplate $record): bool => $record?->channel === MessageChannel::Mail),
            Textarea::make("body.{$locale}")
                ->label(__('comms_panel.templates.fields.body'))
                ->rows(6)
                ->required($required)
                ->maxLength(self::SMS_BODY_MAX)
                ->live(onBlur: true)
                ->helperText(fn (Get $get, ?CommsTemplate $record): ?string => $record?->channel === MessageChannel::Sms ? self::smsCounter((string) $get("body.{$locale}")) : null)
                ->rule(self::variablesRule())
                ->visible(fn (?CommsTemplate $record): bool => $record?->channel !== MessageChannel::Mail),
        ];
    }

    /**
     * Değişken adı => şablona yazılacak ifade (`{{ ad }}`).
     *
     * @return array<string, string>
     */
    private static function variableTokens(CommsTemplate $template): array
    {
        $tokens = [];

        foreach (app(TemplatePreviewer::class)->variables($template) as $variable) {
            $tokens[$variable] = '{{ '.$variable.' }}';
        }

        return $tokens;
    }

    /** SMS kanalında gövde uzunluğu, parça sayısı ve kodlama bilgisi. */
    private static function smsCounter(string $text): string
    {
        $analysis = SmsSegments::analyze($text);

        return __('comms_panel.templates.sms_counter', ['length' => mb_strlen($text), 'segments' => $analysis['segments'], 'encoding' => strtoupper((string) $analysis['encoding'])]);
    }

    /** Metindeki beyaz liste dışı `{{ değişken }}` ifadelerini reddeden kural. */
    private static function variablesRule(): Closure
    {
        return fn (?CommsTemplate $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (! $record instanceof CommsTemplate || ! is_string($value) || $value === '') {
                return;
            }

            $unknown = app(TemplateRenderer::class)->unknownVariables($record->event, $value);

            if ($unknown !== []) {
                $fail(__('comms_panel.templates.validation.unknown_variables', ['variables' => implode(', ', $unknown)]));
            }
        };
    }
}
