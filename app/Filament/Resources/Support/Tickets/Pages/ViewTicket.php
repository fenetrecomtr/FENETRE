<?php

namespace App\Filament\Resources\Support\Tickets\Pages;

use App\Enums\Support\CannedResponseScope;
use App\Filament\Resources\Support\CannedResponses\CannedResponseRenderer;
use App\Filament\Resources\Support\Tickets\Actions\TicketRecordActions;
use App\Filament\Resources\Support\Tickets\TicketOperation;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Filament\Resources\Support\Tickets\TicketTimeline;
use App\Filament\Support\PanelUser;
use App\Models\Cms\PostTranslation;
use App\Models\License;
use App\Models\Support\CannedResponse;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\EmailSanitizer;
use App\Services\Support\Inbound\AttachmentGuard;
use App\Services\Support\Inbound\InboundAttachment;
use App\Services\Support\TicketMergeService;
use App\Services\Support\TicketService;
use App\Site\Routing\SiteUrlGenerator;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Talep ekranı: solda konuşma akışı ve yanıt editörü, sağda müşteri/lisans/kurulum bağlam paneli.
 * Tüm yazma işlemleri `TicketService` / `TicketMergeService` üzerinden yapılır; bu sınıf yalnız arayüz katmanıdır.
 */
class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    /**
     * Yanıt editörünün durumu (`replyComposer` şemasının `statePath`'i).
     *
     * @var array<string, mixed>|null
     */
    public ?array $reply = [];

    /** Sayfa yüklendiğinde (veya son yenilemede) görülen talep sürümü; eşzamanlı değişiklik uyarısı için. */
    public int $loadedVersion = 0;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->loadContext();
        $this->getSchema('replyComposer')->fill(['mode' => 'reply']);
    }

    /** Sayfanın talebi; çerçeve genel `Model` döndürdüğü için burada daraltılır. */
    private function ticket(): Ticket
    {
        /** @var Ticket $ticket */
        $ticket = $this->getRecord();

        return $ticket;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->ticket()->ticket_no;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->ticket()->subject;
    }

    protected function getHeaderActions(): array
    {
        return TicketRecordActions::all();
    }

    /** Kayıt değişikliklerinden sonra talebi ve bağlam ilişkilerini yeniden yükler. */
    public function refreshTicket(): void
    {
        $this->record = $this->resolveRecord($this->ticket()->getRouteKey());
        $this->loadContext();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 3])->schema([
                Group::make([
                    View::make('filament.support.ticket-conversation')->viewData(fn (): array => [
                        'ticket' => $this->ticket(),
                        'entries' => TicketTimeline::for($this->ticket()),
                    ]),
                    EmbeddedSchema::make('replyComposer'),
                ])->columnSpan(['xl' => 2]),
                Group::make([EmbeddedSchema::make('infolist')])->columnSpan(['xl' => 1]),
            ]),
        ]);
    }

    /** Yanıt / iç not editörü. Kapalı, birleştirilmiş veya çöpteki talepte ya da yetkisizken görünmez. */
    public function replyComposer(Schema $schema): Schema
    {
        return $schema
            ->statePath('reply')
            ->components([
                Section::make()
                    ->visible(fn (): bool => $this->canReply())
                    ->schema([
                        ToggleButtons::make('mode')
                            ->hiddenLabel()
                            ->inline()
                            ->live()
                            ->options(['reply' => __('support_panel.composer.reply'), 'note' => __('support_panel.composer.note')])
                            ->icons(['reply' => Heroicon::OutlinedPaperAirplane, 'note' => Heroicon::OutlinedLockClosed])
                            ->default('reply'),
                        Select::make('canned')
                            ->label(__('support_panel.composer.canned'))
                            ->placeholder(__('support_panel.composer.canned_placeholder'))
                            ->options(fn (): array => $this->cannedOptions())
                            ->searchable()
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (?int $state, Get $get, Set $set) => $this->insertCanned($state, $get, $set)),
                        RichEditor::make('body')
                            ->hiddenLabel()
                            ->required()
                            ->maxLength(20000)
                            ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList', 'blockquote']])
                            ->preventFileAttachmentPathTampering(),
                        FileUpload::make('attachments')
                            ->label(__('support_panel.composer.attachments'))
                            ->multiple()
                            ->storeFiles(false)
                            // Durumdaki bir yol, geçici yüklemeye izlenemiyorsa reddedilir: istemci özel diskteki başka bir dosyayı gösteremez.
                            ->preventFilePathTampering()
                            ->maxFiles((int) config('support.inbound.attachments.max_count'))
                            ->maxSize((int) (config('support.inbound.attachments.max_bytes') / 1024))
                            ->visible(fn (Get $get): bool => $get('mode') !== 'note'),
                        Actions::make([
                            Action::make('send')
                                ->label(__('support_panel.composer.send'))
                                ->icon(Heroicon::OutlinedPaperAirplane)
                                ->visible(fn (Get $get): bool => $get('mode') !== 'note')
                                ->action(fn () => $this->submitReply('send')),
                            Action::make('sendPending')
                                ->label(__('support_panel.composer.send_pending'))
                                ->color('gray')
                                ->visible(fn (Get $get): bool => $get('mode') !== 'note')
                                ->action(fn () => $this->submitReply('pending')),
                            Action::make('sendResolve')
                                ->label(__('support_panel.composer.send_resolve'))
                                ->color('gray')
                                ->visible(fn (Get $get): bool => $get('mode') !== 'note')
                                ->action(fn () => $this->submitReply('resolve')),
                            Action::make('addArticle')
                                ->label(__('support_panel.composer.add_article'))
                                ->icon(Heroicon::OutlinedBookOpen)
                                ->color('gray')
                                ->visible(fn (Get $get): bool => $get('mode') !== 'note')
                                ->schema([
                                    Select::make('article_id')
                                        ->label(__('support_panel.composer.article'))
                                        ->required()
                                        ->searchable()
                                        ->getSearchResultsUsing(fn (string $search): array => $this->articleOptions($search))
                                        ->getOptionLabelUsing(fn ($value): ?string => $this->articleTitle((int) $value)),
                                ])
                                ->action(fn (array $data, Get $get, Set $set) => $this->insertArticle((int) $data['article_id'], $get, $set)),
                            Action::make('addNote')
                                ->label(__('support_panel.composer.add_note'))
                                ->icon(Heroicon::OutlinedLockClosed)
                                ->visible(fn (Get $get): bool => $get('mode') === 'note')
                                ->action(fn () => $this->submitReply('note')),
                        ])->key('composerActions'),
                    ]),
            ]);
    }

    /**
     * Yanıtı veya iç notu gönderir.
     *
     * @param  'send'|'pending'|'resolve'|'note'  $outcome
     */
    public function submitReply(string $outcome): void
    {
        $ticket = $this->ticket();
        Gate::authorize('update', $ticket);

        // Editör gizliyken (çöp, kapalı/birleştirilmiş talep) doğrudan Livewire çağrısıyla da yanıt yazılamaz.
        abort_unless($this->canReply(), 403);

        $state = $this->getSchema('replyComposer')->getState();

        if ($this->hasNewerVersion()) {
            $this->refreshTicket();
            Notification::make()->warning()->title(__('support_panel.composer.version_conflict'))->send();

            return;
        }

        $html = (string) $state['body'];
        $plain = app(EmailSanitizer::class)->toPlainText($html);
        $service = app(TicketService::class);
        $agent = PanelUser::current();

        if ($outcome === 'note') {
            TicketOperation::run(fn () => $service->addNote($ticket, $plain, $agent), __('support_panel.notifications.note_added'));
        } else {
            $files = $this->inspectUploads($state['attachments'] ?? []);

            if ($files === null) {
                return;
            }

            $sent = TicketOperation::run(function () use ($service, $ticket, $plain, $html, $agent, $outcome, $files): void {
                $message = $service->reply($ticket, new MessageData($plain, $html), $agent, awaitCustomer: $outcome === 'pending');
                $this->storeAttachments($message, $files);

                if ($outcome === 'resolve') {
                    $service->resolve($ticket, $agent);
                }
            }, __('support_panel.notifications.reply_sent'));

            if (! $sent) {
                return;
            }
        }

        $this->refreshTicket();
        $this->getSchema('replyComposer')->fill(['mode' => $state['mode'] ?? 'reply']);
    }

    /** İletiye bağlı bir eki, talebin yetkisi doğrulanarak indirir. */
    public function downloadAttachment(int $mediaId): ?StreamedResponse
    {
        $ticket = $this->ticket();
        Gate::authorize('view', $ticket);

        $media = Media::query()->findOrFail($mediaId);
        $belongs = $media->model_type === (new SupportMessage)->getMorphClass()
            && SupportMessage::query()->where('ticket_id', $ticket->getKey())->whereKey($media->model_id)->exists();

        abort_unless($belongs, 404);

        return Storage::disk($media->disk)->download($media->getPathRelativeToRoot(), $media->file_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    /** Müşteri iletisinden yeni bir talep bölme eylemi (`mountAction('split', {message: id})`). */
    public function splitAction(): Action
    {
        return Action::make('split')
            ->label(__('support_panel.actions.split'))
            ->icon(Heroicon::OutlinedScissors)
            ->requiresConfirmation()
            ->modalDescription(__('support_panel.merge.split_description'))
            ->action(function (array $arguments): void {
                $ticket = $this->ticket();
                Gate::authorize('merge', $ticket);

                $message = SupportMessage::query()->where('ticket_id', $ticket->getKey())->findOrFail((int) ($arguments['message'] ?? 0));

                $created = null;
                TicketOperation::run(function () use ($ticket, $message, &$created): void {
                    $created = app(TicketMergeService::class)->split($ticket, $message, PanelUser::current());
                }, __('support_panel.notifications.split'));

                $created instanceof Ticket
                    ? $this->redirect(TicketResource::getUrl('view', ['record' => $created]))
                    : $this->refreshTicket();
            });
    }

    /** Ekranın bağımlı olduğu ilişkileri tek seferde yükler; lisans talepte yalnız kimlik olarak tutulur. */
    private function loadContext(): void
    {
        $ticket = $this->ticket();
        $ticket->load(['queue', 'assignee', 'customer', 'contact', 'installation', 'slaPolicy', 'category', 'tags', 'followers.user']);
        $ticket->setRelation('license', $ticket->license_id !== null ? License::query()->with('plan')->find($ticket->license_id) : null);
        $this->loadedVersion = (int) $ticket->version;
    }

    private function hasNewerVersion(): bool
    {
        return (int) Ticket::query()->withTrashed()->whereKey($this->ticket()->getKey())->value('version') > $this->loadedVersion;
    }

    private function canReply(): bool
    {
        $ticket = $this->ticket();

        return ! $ticket->trashed() && ! $ticket->status->isTerminal() && Gate::allows('update', $ticket);
    }

    /**
     * Bilgi bankası makalesi arama sonuçları (talebin diliyle yayımlanmış yazılar).
     *
     * @return array<int, string>
     */
    private function articleOptions(string $search): array
    {
        Gate::authorize('update', $this->ticket());

        return PostTranslation::query()->published()
            ->where('locale', $this->articleLocale())
            ->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')
            ->limit(20)
            ->pluck('title', 'post_id')
            ->all();
    }

    private function articleTitle(int $postId): ?string
    {
        return PostTranslation::query()->where('post_id', $postId)->where('locale', $this->articleLocale())->value('title');
    }

    /** Makaleyi yanıta bağlantı olarak ekler ve talebe kaydeder (`support_ticket_articles`). */
    private function insertArticle(int $postId, Get $get, Set $set): void
    {
        $ticket = $this->ticket();
        Gate::authorize('update', $ticket);

        $translation = PostTranslation::query()->published()->where('post_id', $postId)->where('locale', $this->articleLocale())->with('post')->first();
        $url = $translation === null ? null : app(SiteUrlGenerator::class)->url($translation->post, $this->articleLocale());

        if ($translation === null || $url === null) {
            Notification::make()->danger()->title(__('support_panel.composer.article_unavailable'))->send();

            return;
        }

        TicketOperation::run(fn () => app(TicketService::class)->linkArticle($ticket, $postId, PanelUser::find()));
        $set('body', ((string) $get('body')).'<p><a href="'.e($url).'">'.e($translation->title).'</a></p>');
    }

    private function articleLocale(): string
    {
        return $this->ticket()->requester_locale ?? app()->getLocale();
    }

    /** @return array<int, string> Kişisel yanıtlar yalnız sahibine, kuyruk kapsamlılar yalnız o kuyruğun talebine görünür. */
    private function cannedOptions(): array
    {
        $ticket = $this->ticket();

        return CannedResponse::query()
            ->where('is_active', true)
            ->where(fn (Builder $query): Builder => $query
                ->where(fn (Builder $shared): Builder => $shared
                    ->where('scope', CannedResponseScope::Shared->value)
                    ->where(fn (Builder $queue): Builder => $queue->whereNull('queue_id')->orWhere('queue_id', $ticket->queue_id)))
                ->orWhere(fn (Builder $personal): Builder => $personal
                    ->where('scope', CannedResponseScope::Personal->value)
                    ->where('owner_id', PanelUser::id())))
            ->orderBy('usage_count', 'desc')
            ->get()
            ->mapWithKeys(fn (CannedResponse $response): array => [$response->getKey() => $response->title])
            ->all();
    }

    private function insertCanned(?int $id, Get $get, Set $set): void
    {
        $response = $id !== null ? CannedResponse::query()->find($id) : null;

        if ($response === null || ! Gate::allows('view', $response)) {
            return;
        }

        $text = CannedResponseRenderer::render($response, $this->ticket(), PanelUser::current());
        $paragraphs = collect(preg_split('/\R{2,}/', $text) ?: [])
            ->map(fn (string $paragraph): string => '<p>'.nl2br(e(trim($paragraph))).'</p>')
            ->implode('');

        $set('body', ((string) $get('body')).$paragraphs);
        $set('canned', null);
        $response->increment('usage_count');
    }

    /**
     * Yüklenen ekleri gelen e-posta ekleriyle aynı güvenlik denetiminden geçirir.
     *
     * @param  array<int, mixed>  $uploads
     * @return list<array{name: string, content: string}>|null Reddedilen ek varsa bildirim gösterilir ve null döner.
     */
    private function inspectUploads(array $uploads): ?array
    {
        $attachments = [];

        foreach ($uploads as $upload) {
            $attachments[] = new InboundAttachment($upload->getClientOriginalName(), (string) file_get_contents($upload->getRealPath()), $upload->getMimeType());
        }

        $accepted = [];
        $rejected = [];

        foreach (app(AttachmentGuard::class)->inspectAll($attachments) as $result) {
            $result['verdict']->isAccepted()
                ? $accepted[] = ['name' => $result['name'], 'content' => $result['attachment']->content]
                : $rejected[] = $result['name'].' ('.__('support_inbound.attachment_reasons.'.$result['verdict']->rejection).')';
        }

        if ($rejected !== []) {
            Notification::make()->danger()->title(__('support_panel.composer.attachment_rejected'))->body(implode("\n", $rejected))->send();

            return null;
        }

        return $accepted;
    }

    /** @param  list<array{name: string, content: string}>  $files */
    private function storeAttachments(SupportMessage $message, array $files): void
    {
        foreach ($files as $file) {
            try {
                $message->addMediaFromString($file['content'])
                    ->usingFileName($file['name'])
                    ->usingName(pathinfo($file['name'], PATHINFO_FILENAME))
                    ->toMediaCollection('attachments');
            } catch (Throwable $exception) {
                report($exception);
                Notification::make()->warning()->title(__('support_panel.composer.attachment_failed', ['name' => Str::limit($file['name'], 60)]))->send();
            }
        }
    }
}
