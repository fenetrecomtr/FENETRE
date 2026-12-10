<?php

namespace App\Enums\Comms;

use App\Auth\Permission;
use App\Enums\UserRole;
use App\Models\User;
use InvalidArgumentException;

/**
 * Bir bildirim olayının değişmez meta verisi: kategori, ciddiyet, kitle x kanal haritası, kilit durumu,
 * şablon değişken beyaz listesi ve alıcı çözümleme kuralları. Tek kaynak `NotificationEvent::spec()`'tir.
 */
final readonly class EventSpec
{
    /** Her şablonda bulunan ortak değişkenler (alıcı ve marka bilgisi dağıtıcıdan gelir). */
    public const BASE_VARIABLES = ['brand.name', 'brand.url', 'recipient.name', 'action_url', 'repeat_count'];

    /**
     * @param  array<string, list<MessageChannel>>  $audiences  Kitle değeri => kanallar
     * @param  list<string>  $off  Varsayılan KAPALI hücreler ("kitle:kanal"); matristen açılabilir
     * @param  list<string>  $lockedAudiences  Alıcının kapatamayacağı kitleler (kitle değerleri)
     * @param  list<string>  $variables  Olaya özgü şablon değişkenleri (noktalı yol)
     * @param  list<UserRole>  $roles  Yönetici kitlesi yalnız bu rollerle sınırlıysa roller (boş = yalnız izin)
     * @param  string|null  $action  Düğme etiketi anahtarı (`notification_events.actions.*`); null = düğme yok
     * @param  int  $throttleMinutes  Aynı olay + konu için tekrar bastırma penceresi (0 = yok)
     * @param  bool  $sensitive  Tek kullanımlık bağlantı/sır taşır: günlükte gizlenir, kuyruğa girmeden gönderilir
     */
    public function __construct(
        public NotificationCategory $category,
        public NotificationSeverity $severity,
        public array $audiences,
        public array $off = [],
        public array $lockedAudiences = [],
        public array $variables = [],
        public ?Permission $permission = null,
        public array $roles = [],
        public ?string $action = null,
        public int $throttleMinutes = 0,
        public bool $sensitive = false,
    ) {}

    /**
     * Okunaklı kurucu: kategori, ciddiyet ve kanallar metin olarak verilir.
     *
     * @param  array<string, list<string>>  $audiences
     * @param  bool|list<string>  $locked  true = tüm kitleler kilitli
     * @param  list<string>  $vars
     * @param  list<string>  $off
     * @param  list<UserRole>  $roles
     */
    public static function make(
        string $category,
        string $severity,
        array $audiences,
        bool|array $locked = false,
        array $vars = [],
        array $off = [],
        ?Permission $permission = null,
        array $roles = [],
        ?string $action = null,
        int $throttle = 0,
        bool $sensitive = false,
    ): self {
        $map = [];

        foreach ($audiences as $audience => $channels) {
            $map[Audience::from($audience)->value] = array_map(MessageChannel::from(...), $channels);
        }

        if ($map === []) {
            throw new InvalidArgumentException('Bir olay en az bir kitleye sahip olmalıdır.');
        }

        return new self(
            category: NotificationCategory::from($category),
            severity: NotificationSeverity::from($severity),
            audiences: $map,
            off: $off,
            lockedAudiences: $locked === true ? array_keys($map) : ($locked === false ? [] : $locked),
            variables: $vars,
            permission: $permission,
            roles: $roles,
            action: $action,
            throttleMinutes: $throttle,
            sensitive: $sensitive,
        );
    }

    /** @return list<Audience> */
    public function audienceList(): array
    {
        return array_map(Audience::from(...), array_keys($this->audiences));
    }

    public function hasAudience(Audience $audience): bool
    {
        return isset($this->audiences[$audience->value]);
    }

    /** Yönetici kitlesi uygunluğu: rol sınırı ve izin birlikte aranır (dağıtıcı ve tercih matrisi tek kuralı paylaşır). */
    public function staffEligible(User $user): bool
    {
        if ($this->roles !== [] && ! in_array($user->role, $this->roles, true)) {
            return false;
        }

        return $this->permission === null || $user->hasPermission($this->permission);
    }

    /**
     * Kitlenin kanalları. Olayda bulunmayan kitle için (örn. açıkça verilen yabancı alıcı) tüm kanalların birleşimi döner.
     *
     * @return list<MessageChannel>
     */
    public function channelsFor(Audience $audience): array
    {
        return $this->audiences[$audience->value] ?? $this->allChannels();
    }

    /** @return list<MessageChannel> Olayın tüm kitlelerindeki kanalların birleşimi */
    public function allChannels(): array
    {
        $union = [];

        foreach ($this->audiences as $channels) {
            foreach ($channels as $channel) {
                $union[$channel->value] = $channel;
            }
        }

        return array_values($union);
    }

    /** Kitle x kanal hücresi varsayılan olarak açık mı? */
    public function isDefaultEnabled(Audience $audience, MessageChannel $channel): bool
    {
        return in_array($channel, $this->channelsFor($audience), true)
            && ! in_array($audience->value.':'.$channel->value, $this->off, true);
    }

    /** Alıcı bu kitlede bildirimi kapatamaz mı? */
    public function isLocked(Audience $audience): bool
    {
        return in_array($audience->value, $this->lockedAudiences, true);
    }

    /**
     * Şablonda kullanılabilecek tüm değişkenler (ortak + olaya özgü).
     *
     * @return list<string>
     */
    public function allowedVariables(): array
    {
        return [...self::BASE_VARIABLES, ...$this->variables];
    }
}
