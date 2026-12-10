<?php

namespace App\Notifications\Comms;

use App\Enums\Comms\Audience;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Notifications\Comms\Channels\OutboundMailChannel;
use App\Notifications\Comms\Channels\OutboundSmsChannel;
use App\Services\Comms\PreferenceEvaluator;
use App\Services\Comms\Recipient;
use App\Services\Comms\RenderedMessage;
use App\Services\Comms\TemplateRenderer;
use ArrayObject;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;

/**
 * Katalogdaki her olayın tek bildirim sınıfı. Kanalları tercih/bastırma kurallarından (`PreferenceEvaluator`) gelir:
 * `database` + `broadcast` (Filament bildirim zili, Reverb) ve gönderim günlüğüne yazan `OutboundMailChannel` / `OutboundSmsChannel`.
 *
 * `NotificationDispatcher` kanalları önceden hesaplayıp verir; doğrudan `$user->notify(...)` ile kullanılırsa
 * (örn. mevcut kullanıcı bildirimleri) kanallar bildirim anında hesaplanır. Alt sınıflar yalnız olayı ve
 * `variables()` ile olaya özgü değişkenleri bildirir.
 */
class CatalogNotification extends Notification
{
    /**
     * Bu bildirimle oluşan gönderim kayıtları. Laravel her kanal için bildirimi kopyaladığından kayıtlar
     * nesne üzerinden paylaşılır; kopyalar aynı toplayıcıya yazar.
     *
     * @var ArrayObject<int, OutboundMessage>
     */
    private ArrayObject $messages;

    private ?Recipient $resolvedRecipient;

    /**
     * @param  array<string, mixed>  $data  Şablon değişkenleri
     * @param  list<MessageChannel>|null  $channels  Önceden hesaplanmış izinli kanallar (null = bildirim anında hesaplanır)
     */
    public function __construct(
        public readonly NotificationEvent $event,
        public readonly array $data = [],
        public readonly ?Model $subject = null,
        public readonly ?array $channels = null,
        public readonly ?string $dedupe = null,
        public readonly ?int $triggeredBy = null,
        ?Recipient $recipient = null,
    ) {
        $this->resolvedRecipient = $recipient;
        $this->messages = new ArrayObject;
    }

    /**
     * Alt sınıfların alıcıya göre hesapladığı değişkenler (örn. imzalı bağlantı).
     *
     * @return array<string, mixed>
     */
    public function variables(object $notifiable): array
    {
        return [];
    }

    /** @return list<string|class-string> */
    public function via(object $notifiable): array
    {
        $recipient = $this->recipientFor($notifiable);
        $channels = $this->channels ?? app(PreferenceEvaluator::class)->allowedChannels($this->event, $recipient);

        return array_map(fn (MessageChannel $channel): string => match ($channel) {
            MessageChannel::Database => 'database',
            MessageChannel::Broadcast => 'broadcast',
            MessageChannel::Mail => OutboundMailChannel::class,
            MessageChannel::Sms => OutboundSmsChannel::class,
        }, $channels);
    }

    /** Bildirimin alıcısı; açıkça verilmediyse bildirim yapılan nesneden türetilir. */
    public function recipientFor(object $notifiable): Recipient
    {
        // Sonuç önbelleğe alınmaz: aynı örnek birden çok alıcıya gönderilirse her alıcı kendi adresine gitmelidir.
        $recipient = $this->resolvedRecipient ?? $this->deriveRecipient($notifiable);

        return $this->locale !== null ? $recipient->withLocale($this->locale) : $recipient;
    }

    /**
     * Şablonu dolduran tüm değişkenler: çağıranın verdikleri + alt sınıf + alıcı adı.
     *
     * @return array<string, mixed>
     */
    public function dataFor(object $notifiable): array
    {
        return [
            ...$this->data,
            ...$this->variables($notifiable),
            'recipient.name' => $this->recipientFor($notifiable)->name ?? '',
        ];
    }

    /** Kanal sürücüleri oluşturdukları gönderim kaydını buraya bildirir. */
    public function collect(?OutboundMessage $message): void
    {
        if ($message !== null) {
            $this->messages->append($message);
        }
    }

    /** @return list<OutboundMessage> */
    public function messages(): array
    {
        return array_values($this->messages->getArrayCopy());
    }

    /**
     * Filament bildirim zili kaydı: başlık, gövde, ciddiyete göre durum ve (varsa) eylem düğmesi.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->filamentNotification($notifiable)->getDatabaseMessage();
    }

    /** Reverb canlı yayını: panel bildirimiyle aynı içerik. */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return $this->filamentNotification($notifiable)->getBroadcastMessage();
    }

    /**
     * Laravel `mail` kanalı ve önizleme uyumu için şablondan üretilmiş ileti. Gerçek gönderim `OutboundMailChannel`
     * ile günlüğe yazılarak yapılır; bu yöntem aynı içeriği `MailMessage` olarak da okunabilir kılar.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $rendered = $this->render($notifiable, MessageChannel::Mail);
        $message = (new MailMessage)->subject((string) $rendered?->subject);

        foreach (preg_split('/\R{2,}/', (string) $rendered?->body) ?: [] as $paragraph) {
            $message->line($paragraph);
        }

        if ($rendered?->actionUrl !== null && $rendered->actionLabel !== null) {
            $message->action($rendered->actionLabel, $rendered->actionUrl);
        }

        return $message;
    }

    private function filamentNotification(object $notifiable): FilamentNotification
    {
        $rendered = $this->render($notifiable, MessageChannel::Database);
        $spec = $this->event->spec();

        $notification = FilamentNotification::make()
            ->title((string) $rendered?->subject)
            ->body($rendered?->body)
            ->viewData(['event' => $this->event->value, 'category' => $spec->category->value, 'severity' => $spec->severity->value]);

        match ($spec->severity) {
            NotificationSeverity::Critical => $notification->danger(),
            NotificationSeverity::Warning => $notification->warning(),
            default => $notification->info(),
        };

        if ($rendered?->actionUrl !== null && $rendered->actionLabel !== null) {
            $notification->actions([Action::make('open')->label($rendered->actionLabel)->url($rendered->actionUrl)->button()]);
        }

        return $notification;
    }

    private function render(object $notifiable, MessageChannel $channel): ?RenderedMessage
    {
        return app(TemplateRenderer::class)->render($this->event, $channel, $this->recipientFor($notifiable)->locale, $this->dataFor($notifiable));
    }

    private function deriveRecipient(object $notifiable): Recipient
    {
        $spec = $this->event->spec();

        if ($notifiable instanceof User) {
            return Recipient::forUser($notifiable, $spec->hasAudience(Audience::Staff) ? Audience::Staff : Audience::User);
        }

        $email = $notifiable instanceof AnonymousNotifiable
            ? Arr::get($notifiable->routes, 'mail')
            : (method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('mail', $this) : null);

        return Recipient::raw(is_string($email) ? $email : null, $this->locale, audience: $spec->audienceList()[0]);
    }
}
