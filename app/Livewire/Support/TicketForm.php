<?php

namespace App\Livewire\Support;

use App\Enums\Support\DeflectionEvent;
use App\Enums\Support\TicketType;
use App\Livewire\Support\Concerns\ManagesAttachments;
use App\Livewire\Support\Concerns\ReportsFormErrors;
use App\Livewire\Support\Concerns\ResetsTurnstile;
use App\Services\Support\Portal\ArticleSuggester;
use App\Services\Support\Portal\DeflectionRecorder;
use App\Services\Support\Portal\Forms\PlainFormResult;
use App\Services\Support\Portal\Forms\PlainFormStamp;
use App\Services\Support\Portal\Forms\PortalFormRejected;
use App\Services\Support\Portal\Forms\TicketSubmission;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalTurnstile;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Genel destek talebi formu (gönderim kuralı `TicketSubmission`; betiksiz POST yedeği de onu kullanır). Koruma katmanları: tuzak alan (honeypot), formun çizilme anından hesaplanan
 * doldurma süresi, IP ve e-posta başına oran sınırı, tek seferlik gönderim kimliği (çift gönderim yok),
 * ek denetimi ve engel/spam denetimi (`TicketService`). Konu yazılırken bilgi bankası makalesi önerilir.
 */
class TicketForm extends Component
{
    use ManagesAttachments;
    use ReportsFormErrors;
    use ResetsTurnstile;
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $subject = '';

    public string $body = '';

    public string $type = 'question';

    /** İsteğe bağlı: sorunun yaşandığı alan adı (yalnız bağlam için). */
    public string $domain = '';

    /** İsteğe bağlı: lisans anahtarı. Alan adıyla birlikte doğrulanırsa talep lisansa bağlanır; yanlışsa sessizce yok sayılır. */
    public string $licenseKey = '';

    public bool $consent = false;

    /** Tuzak alan: insan görmez, bot doldurur. */
    public string $website = '';

    #[Locked]
    public int $renderedAt = 0;

    #[Locked]
    public string $submissionId = '';

    /** @var list<array{id: int, title: string, url: string, excerpt: ?string}> */
    #[Locked]
    public array $suggestions = [];

    /** @var list<int> Bu formda bir kez gösterilmiş makaleler (olay tekrarı yok). */
    #[Locked]
    public array $shownIds = [];

    /** @var list<string> Bu formda yazılmış geri bildirim olayları (`olay:makale`); aynı olay tekrar çağrılınca istatistik şişmez. */
    #[Locked]
    public array $recordedEvents = [];

    public function mount(): void
    {
        $this->renderedAt = now()->getTimestamp();
        $this->submissionId = (string) Str::ulid();
        $this->restorePlainResult(PlainFormResult::take(PlainFormResult::TICKET));
    }

    /** Konu değiştikçe (debounce'lu) bilgi bankasında öneri arar. */
    public function updatedSubject(): void
    {
        $found = app(ArticleSuggester::class)->suggest($this->subject, app()->getLocale());

        $this->suggestions = array_map(fn ($suggestion): array => [
            'id' => $suggestion->entryId,
            'title' => $suggestion->title,
            'url' => $suggestion->url,
            'excerpt' => $suggestion->excerpt,
        ], $found);

        $fresh = array_values(array_diff(array_column($this->suggestions, 'id'), $this->shownIds));
        app(DeflectionRecorder::class)->suggested($fresh, app()->getLocale());
        $this->shownIds = array_values(array_unique([...$this->shownIds, ...$fresh]));
    }

    /** Öneri açıldı: bilgi bankası kaydı "işe yaradı" sayılır. */
    public function articleOpened(int $entryId): void
    {
        $this->recordOnce($entryId, DeflectionEvent::Helpful);
    }

    /** Öneri işe yaramadı: listeden kalkar ve olay yazılır. */
    public function articleDismissed(int $entryId): void
    {
        if (in_array($entryId, $this->shownIds, true)) {
            $this->recordOnce($entryId, DeflectionEvent::NotHelpful);
            $this->suggestions = array_values(array_filter($this->suggestions, fn (array $row): bool => $row['id'] !== $entryId));
        }
    }

    /** Gösterilmiş makale için olayı form başına yalnız bir kez yazar. */
    private function recordOnce(int $entryId, DeflectionEvent $event): void
    {
        $key = $event->value.':'.$entryId;

        if (! in_array($entryId, $this->shownIds, true) || in_array($key, $this->recordedEvents, true)) {
            return;
        }

        app(DeflectionRecorder::class)->record($entryId, $event, app()->getLocale());
        $this->recordedEvents[] = $key;
    }

    public function submit(TicketSubmission $submission): void
    {
        if ($submission->isTrapped($this->website)) {
            $this->redirect($submission->receivedUrl());

            return;
        }

        $data = $this->validateSubmission($submission->rules(), $submission->attributes());

        try {
            $result = $submission->submit($data, $this->attachments, $this->submissionId, $this->renderedAt, $this->turnstileToken, (string) request()->ip(), $this->shownIds);
        } catch (PortalFormRejected $rejection) {
            $this->rejectSubmission($rejection->field, $rejection->getMessage());

            return;
        }

        session()->flash('support_rejected_attachments', $result['rejected']);

        $this->redirect($result['url']);
    }

    public function render(PortalTurnstile $turnstile, PortalConfig $config, GeneralSettings $general): View
    {
        return view('livewire.support.ticket-form', [
            'types' => TicketType::cases(),
            'attachmentRows' => $this->attachmentRows(),
            'bodyMax' => $config->bodyMaxLength(),
            'maxAttachments' => $config->maxAttachments(),
            'captcha' => $turnstile->siteKey() === null ? null : ['siteKey' => $turnstile->siteKey(), 'scriptUrl' => $turnstile->scriptUrl()],
            'plainStamp' => $turnstile->allowsPlainSubmission() ? PlainFormStamp::seal($this->renderedAt, $this->submissionId) : null,
            'unavailable' => $turnstile->misconfigured(),
            'contactEmail' => trim((string) $general->support_email),
        ]);
    }

    protected function afterFailedSubmission(): void
    {
        $this->resetTurnstile();
    }
}
