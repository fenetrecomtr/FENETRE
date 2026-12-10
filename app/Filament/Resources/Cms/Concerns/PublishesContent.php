<?php

namespace App\Filament\Resources\Cms\Concerns;

use App\Enums\Cms\PublishStatus;
use App\Enums\Cms\RevisionEvent;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Contracts\PublishableContent;
use App\Site\Exceptions\InvalidSlugException;
use App\Site\Exceptions\PublishingException;
use App\Site\Exceptions\SlugConflictException;
use App\Site\Exceptions\StaleContentException;
use App\Site\Preview\PreviewLinks;
use App\Site\Publishing\PublishingService;
use App\Site\Publishing\RevisionRecorder;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SlugGuard;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Düzenleme sayfasının yayın eylemleri: yayımla/zamanla, yayından kaldır, arşivle, varsayılan dilden taslak kopyala
 * ve yayımdaki dillerde siteyi aç. Tüm yaşam döngüsü geçişleri `PublishingService` üzerinden yürür; eylem yalnız
 * kaydedilmemiş değişiklikleri önce kaydeder, yetkiyi (`publish` politikası) sunucuda yeniden denetler ve sonucu bildirir.
 */
trait PublishesContent
{
    abstract protected function contentRecord(): Model&PublishableContent;

    /** Kayıt sonrası form durumunu veritabanından yeniler (yeni sürüm numaraları, normalleşmiş bloklar). */
    protected function refreshLocaleState(): void
    {
        $this->contentRecord()->unsetRelation('translations')->unsetRelation('seo');
        $this->refreshFormData(['translations', 'seo']);
    }

    /** @return list<Action|ActionGroup> */
    protected function publishingActions(): array
    {
        return [
            $this->publishAction(),
            $this->unpublishAction(),
            $this->archiveAction(),
            $this->copyFromDefaultAction(),
            $this->previewAction(),
            $this->viewOnSiteAction(),
        ];
    }

    private function publishAction(): Action
    {
        return Action::make('publish')
            ->label(__('cms_panel.actions.publish'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->color('success')
            ->visible(fn (): bool => $this->canPublish())
            ->modalHeading(__('cms_panel.actions.publish'))
            ->modalDescription(__('cms_panel.actions.publish_description'))
            ->modalSubmitActionLabel(__('cms_panel.actions.publish'))
            ->schema(fn (): array => [
                Select::make('locale')
                    ->label(__('cms_panel.fields.language'))
                    ->options(fn (): array => $this->localeOptions())
                    ->default(config('locales.default'))
                    ->required()
                    ->native(false),
                DateTimePicker::make('scheduled_at')
                    ->label(__('cms_panel.fields.scheduled_at'))
                    ->helperText(__('cms_panel.helpers.scheduled_at'))
                    ->native(false)
                    ->seconds(false)
                    ->minDate(now()),
            ])
            ->action(fn (array $data) => $this->runLifecycle(
                fn (PublishingService $service, Model&PublishableContent $record): ContentTranslation => $service->publish(
                    $record,
                    (string) $data['locale'],
                    filled($data['scheduled_at'] ?? null) ? Carbon::parse($data['scheduled_at']) : null,
                ),
                fn (ContentTranslation $row): string => $row->status === PublishStatus::Scheduled ? 'scheduled' : 'published',
            ));
    }

    private function unpublishAction(): Action
    {
        return Action::make('unpublish')
            ->label(__('cms_panel.actions.unpublish'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('warning')
            ->visible(fn (): bool => $this->canPublish())
            ->requiresConfirmation()
            ->modalDescription(__('cms_panel.actions.unpublish_description'))
            ->schema(fn (): array => [$this->liveLocaleSelect()])
            ->action(fn (array $data) => $this->runLifecycle(
                fn (PublishingService $service, Model&PublishableContent $record): ContentTranslation => $service->unpublish($record, (string) $data['locale']),
                fn (): string => 'unpublished',
            ));
    }

    private function archiveAction(): Action
    {
        return Action::make('archive')
            ->label(__('cms_panel.actions.archive'))
            ->icon(Heroicon::OutlinedArchiveBox)
            ->color('gray')
            ->visible(fn (): bool => $this->canPublish())
            ->requiresConfirmation()
            ->modalDescription(__('cms_panel.actions.archive_description'))
            ->schema(fn (): array => [$this->liveLocaleSelect()])
            ->action(fn (array $data) => $this->runLifecycle(
                fn (PublishingService $service, Model&PublishableContent $record): ContentTranslation => $service->archive($record, (string) $data['locale']),
                fn (): string => 'archived',
            ));
    }

    private function copyFromDefaultAction(): Action
    {
        $default = (string) config('locales.default');

        return Action::make('copyFromDefault')
            ->label(__('cms_panel.actions.copy_from_default'))
            ->icon(Heroicon::OutlinedLanguage)
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('update', $this->getRecord()))
            ->modalDescription(__('cms_panel.actions.copy_from_default_description', ['language' => config("locales.supported.{$default}")]))
            ->schema([
                Select::make('locales')
                    ->label(__('cms_panel.fields.languages'))
                    ->options(fn (): array => $this->copyTargets())
                    ->multiple()
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data): void {
                $copied = $this->copyDefaultTo((array) $data['locales']);

                Notification::make()->success()->title(trans_choice('cms_panel.notifications.copied', $copied))->send();
                $this->refreshLocaleState();
            });
    }

    /**
     * Taslak dahil dil satırlarının imzalı, geçici önizleme bağlantıları (yeni sekmede açılır). Önizleme son
     * KAYDEDİLMİŞ halini gösterir; kaydedilmemiş değişiklikler görünmez.
     */
    private function previewAction(): ActionGroup
    {
        $record = $this->contentRecord();
        $links = app(PreviewLinks::class);
        $actions = [];

        foreach ($record->translations()->pluck('locale') as $locale) {
            $actions[] = Action::make("preview-{$locale}")
                ->label(config("locales.supported.{$locale}"))
                ->url($links->url($record, (string) $locale), shouldOpenInNewTab: true);
        }

        return ActionGroup::make($actions)
            ->label(__('cms_panel.actions.preview'))
            ->icon(Heroicon::OutlinedEye)
            ->button()
            ->color('gray')
            ->visible($actions !== [] && Gate::allows('update', $record));
    }

    private function viewOnSiteAction(): ActionGroup
    {
        $paths = app(SiteUrlGenerator::class)->alternates($this->getRecord());
        $actions = [];

        foreach ($paths as $locale => $path) {
            $actions[] = Action::make("view-{$locale}")
                ->label(config("locales.supported.{$locale}"))
                ->url($path, shouldOpenInNewTab: true);
        }

        return ActionGroup::make($actions)
            ->label(__('cms_panel.actions.view_on_site'))
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->button()
            ->color('gray')
            ->visible($actions !== []);
    }

    private function canPublish(): bool
    {
        return Gate::allows('publish', $this->getRecord());
    }

    /**
     * Yaşam döngüsü geçişini çalıştırır: yetki, kayıt, servis çağrısı, sonuç bildirimi ve form yenileme.
     *
     * @param  Closure(PublishingService, Model&PublishableContent): ContentTranslation  $run
     * @param  Closure(ContentTranslation): string  $outcome  Bildirim anahtarı (`published`, `scheduled`...).
     */
    private function runLifecycle(Closure $run, Closure $outcome): void
    {
        abort_unless($this->canPublish(), 403);

        $this->contentWriteFailed = false;
        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

        if ($this->contentWriteFailed) {
            return;
        }

        $record = $this->contentRecord();

        try {
            $row = $run(app(PublishingService::class), $record);
        } catch (PublishingException $exception) {
            Notification::make()->danger()->title(__('cms_panel.notifications.publish_blocked'))->body(implode("\n", $exception->reasons))->persistent()->send();

            return;
        } catch (StaleContentException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->persistent()->send();

            return;
        }

        Notification::make()->success()->title(__('cms_panel.notifications.'.$outcome($row), ['language' => config("locales.supported.{$row->locale}")]))->send();
        $this->refreshLocaleState();
    }

    /** @return array<string, string> Dil => "Dil (durum)". */
    private function localeOptions(): array
    {
        $rows = $this->contentRecord()->translations()->get()->keyBy('locale');
        $options = [];

        foreach (config('locales.supported') as $locale => $language) {
            $row = $rows->get($locale);
            $options[$locale] = $language.' ('.($row instanceof ContentTranslation ? $row->status->label() : __('cms_panel.status.missing')).')';
        }

        return $options;
    }

    private function liveLocaleSelect(): Select
    {
        return Select::make('locale')
            ->label(__('cms_panel.fields.language'))
            ->options(function (): array {
                $live = $this->contentRecord()->translations()
                    ->whereIn('status', [PublishStatus::Published->value, PublishStatus::Scheduled->value])
                    ->pluck('locale')->all();

                return array_intersect_key($this->localeOptions(), array_flip($live));
            })
            ->required()
            ->native(false);
    }

    /** @return array<string, string> Varsayılan dilden kopyalanabilecek (boş/taslak) hedef diller. */
    private function copyTargets(): array
    {
        $rows = $this->contentRecord()->translations()->get()->keyBy('locale');
        $targets = [];

        foreach (config('locales.supported') as $locale => $language) {
            $row = $rows->get($locale);

            if ($locale !== config('locales.default') && (! $row instanceof ContentTranslation || ($row->status === PublishStatus::Draft && blank($row->blocks)))) {
                $targets[$locale] = $language;
            }
        }

        return $targets;
    }

    /**
     * Varsayılan dilin başlık, özet ve bloklarını hedef dillere TASLAK olarak kopyalar (çeviri yapılmaz;
     * editör kopyayı kendi dilinde yeniden yazar). Dolu/yayımdaki satırlara dokunulmaz.
     *
     * @param  list<string>  $locales
     */
    private function copyDefaultTo(array $locales): int
    {
        $record = $this->contentRecord();
        $source = $record->translationFor((string) config('locales.default'));

        if (! $source instanceof ContentTranslation) {
            return 0;
        }

        $copied = 0;

        $summary = Arr::only($source->getAttributes(), ['summary', 'excerpt']);

        foreach (array_intersect($locales, array_keys($this->copyTargets())) as $locale) {
            $row = $record->translationFor($locale) ?? $record->translations()->make(['locale' => $locale]);
            $row->fill([
                ...$summary,
                'title' => $source->displayTitle(),
                'slug' => app(SlugGuard::class)->slugify($source->displayTitle(), $locale),
                'blocks' => $source->blocks,
                'status' => PublishStatus::Draft,
            ]);

            try {
                // Satır ve sürüm kaydı birlikte yazılır; biri başarısız olursa ikisi de geri alınır.
                DB::transaction(function () use ($record, $row): void {
                    $row->save();
                    app(RevisionRecorder::class)->record($record, $row, RevisionEvent::Saved);
                });
            } catch (SlugConflictException|InvalidSlugException $exception) {
                Notification::make()->warning()->title(config("locales.supported.{$locale}"))->body($exception->getMessage())->send();

                continue;
            }

            $copied++;
        }

        return $copied;
    }
}
