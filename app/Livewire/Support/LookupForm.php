<?php

namespace App\Livewire\Support;

use App\Livewire\Support\Concerns\ReportsFormErrors;
use App\Livewire\Support\Concerns\ResetsTurnstile;
use App\Services\Support\Portal\Forms\LookupSubmission;
use App\Services\Support\Portal\Forms\PlainFormResult;
use App\Services\Support\Portal\Forms\PlainFormStamp;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalTurnstile;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Taleplerimi bul": e-posta adresine takip bağlantısı yollar. Adres sistemde olsa da olmasa da, sınır aşılsa da
 * aşılmasa da kullanıcı aynı yanıtı görür (adres tahmin oracle'ı yok).
 */
class LookupForm extends Component
{
    use ReportsFormErrors;
    use ResetsTurnstile;

    public string $email = '';

    /** Tuzak alan. */
    public string $website = '';

    public bool $sent = false;

    #[Locked]
    public int $renderedAt = 0;

    public function mount(): void
    {
        $this->renderedAt = now()->getTimestamp();
        $result = PlainFormResult::take(PlainFormResult::LOOKUP);
        $this->restorePlainResult($result);
        $this->sent = $result['sent'] ?? false;
    }

    public function submit(LookupSubmission $submission): void
    {
        $data = $this->validateSubmission($submission->rules(), $submission->attributes());
        $submission->submit($data['email'], $this->website, $this->renderedAt, $this->turnstileToken, (string) request()->ip());
        $this->sent = true;
    }

    protected function afterFailedSubmission(): void
    {
        $this->resetTurnstile();
    }

    public function render(PortalTurnstile $turnstile, PortalConfig $config): View
    {
        return view('livewire.support.lookup-form', [
            'captcha' => $turnstile->siteKey() === null ? null : ['siteKey' => $turnstile->siteKey(), 'scriptUrl' => $turnstile->scriptUrl()],
            'plainStamp' => $turnstile->allowsPlainSubmission() ? PlainFormStamp::seal($this->renderedAt) : null,
            'unavailable' => $turnstile->misconfigured(),
            'validHours' => $config->lookupTtlHours(),
        ]);
    }
}
