<?php

namespace App\Services\Comms\Panel;

use App\Enums\Comms\Audience;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use App\Models\Comms\NotificationRule;
use App\Models\Comms\UserNotificationPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Yönetici kullanıcının kişisel bildirim tercih matrisi: olay x kanal hücreleri.
 *
 * Yalnız kullanıcının alabildiği olaylar (rol + izin) ve yönetici panelinde anlamlı kanallar (panel içi, e-posta) listelenir.
 * Hücre değeri "sistem kuralı (matris) -> kullanıcı geçersiz kılması" sırasıyla çözülür; kilitli ve kritik hücreler
 * kullanıcı tarafından değiştirilemez. Kayıt, yalnız kuraldan FARKLI seçimleri `comms_user_preferences` tablosuna yazar:
 * kurala dönen seçimin geçersiz kılması silinir, böylece sonradan değişen sistem kuralı bu hücrede kendiliğinden geçerli olur.
 * Etkiyi `PreferenceEvaluator` uygular; bu sınıf yalnız kaydı yönetir.
 */
class UserPreferenceMatrix
{
    /** Kullanıcı tercihine açık kanallar (canlı yayın panel içi bildirime bağlıdır, SMS'in yönetici kullanıcıda adresi yoktur). */
    private const CHANNELS = [MessageChannel::Database, MessageChannel::Mail];

    /**
     * Kullanıcının görebileceği olaylar ve hücreleri.
     *
     * @return list<array{event: NotificationEvent, cells: array<string, array{enabled: bool, locked: bool}>}>
     */
    public function for(User $user): array
    {
        $rules = $this->rules($user);
        $overrides = $this->overrides($user);
        $rows = [];

        foreach (NotificationEvent::cases() as $event) {
            if (! $this->isEligible($event, $user)) {
                continue;
            }

            $cells = [];

            foreach ($this->channelsOf($event) as $channel) {
                $cells[$channel->value] = $this->cell($event, $channel, $rules, $overrides);
            }

            if ($cells !== []) {
                $rows[] = ['event' => $event, 'cells' => $cells];
            }
        }

        return $rows;
    }

    /**
     * Tercihleri kaydeder. Kilitli/kritik hücreler ve kullanıcının göremediği olaylar sessizce yok sayılır.
     *
     * @param  array<string, array<string, bool>>  $state  Olay anahtarı => kanal => seçim
     */
    public function save(User $user, array $state): void
    {
        $rules = $this->rules($user);
        $overrides = $this->overrides($user);

        DB::transaction(function () use ($user, $state, $rules, $overrides): void {
            foreach (NotificationEvent::cases() as $event) {
                if (! isset($state[$event->value]) || ! $this->isEligible($event, $user)) {
                    continue;
                }

                foreach ($this->channelsOf($event) as $channel) {
                    $this->saveCell($user, $event, $channel, $state[$event->value][$channel->value] ?? null, $rules, $overrides);
                }
            }
        });
    }

    /** Olay anahtarının form durum yolunda güvenli (noktasız) biçimi. */
    public static function stateKey(NotificationEvent $event): string
    {
        return str_replace('.', '__', $event->value);
    }

    /**
     * @param  array<string, NotificationRule>  $rules
     * @param  array<string, UserNotificationPreference>  $overrides
     */
    private function saveCell(User $user, NotificationEvent $event, MessageChannel $channel, mixed $choice, array $rules, array $overrides): void
    {
        $cell = $this->cell($event, $channel, $rules, $overrides);

        if ($cell['locked'] || ! is_bool($choice)) {
            return;
        }

        $key = $event->value.'|'.$channel->value;
        $base = $this->baseValue($event, $channel, $rules);

        if ($choice === $base) {
            if (isset($overrides[$key])) {
                $overrides[$key]->delete();
            }

            return;
        }

        UserNotificationPreference::query()->updateOrCreate(
            ['user_id' => $user->getKey(), 'event' => $event->value, 'channel' => $channel->value],
            ['is_enabled' => $choice],
        );
    }

    /**
     * @param  array<string, NotificationRule>  $rules
     * @param  array<string, UserNotificationPreference>  $overrides
     * @return array{enabled: bool, locked: bool}
     */
    private function cell(NotificationEvent $event, MessageChannel $channel, array $rules, array $overrides): array
    {
        $spec = $event->spec();
        $key = $event->value.'|'.$channel->value;
        $locked = $spec->isLocked(Audience::Staff) || ($rules[$key]->is_locked ?? false) || $spec->severity === NotificationSeverity::Critical;

        if ($locked) {
            return ['enabled' => $spec->severity === NotificationSeverity::Critical || $this->baseValue($event, $channel, $rules), 'locked' => true];
        }

        return ['enabled' => $overrides[$key]->is_enabled ?? $this->baseValue($event, $channel, $rules), 'locked' => false];
    }

    /**
     * Sistem kuralının (yoksa katalog varsayılanının) değeri.
     *
     * @param  array<string, NotificationRule>  $rules
     */
    private function baseValue(NotificationEvent $event, MessageChannel $channel, array $rules): bool
    {
        return $rules[$event->value.'|'.$channel->value]->is_enabled ?? $event->spec()->isDefaultEnabled(Audience::Staff, $channel);
    }

    /** @return list<MessageChannel> Olayın yönetici kitlesindeki, tercihe açık kanalları */
    private function channelsOf(NotificationEvent $event): array
    {
        $available = $event->spec()->channelsFor(Audience::Staff);

        return array_values(array_filter(self::CHANNELS, fn (MessageChannel $channel): bool => in_array($channel, $available, true)));
    }

    /**
     * Olay yönetici kitlesine açık mı ve kullanıcının rolü/izni onu alabiliyor mu?
     * Kural `PreferenceEvaluator`'ın yönetici uygunluk denetimiyle aynıdır (rol sınırı + izin); sorgusuz olduğundan
     * yaklaşık 70 olayın listesi tek sayfada ucuz kalır.
     */
    private function isEligible(NotificationEvent $event, User $user): bool
    {
        $spec = $event->spec();

        if (! $spec->hasAudience(Audience::Staff)) {
            return false;
        }

        if ($spec->roles !== [] && ! in_array($user->role, $spec->roles, true)) {
            return false;
        }

        return $spec->permission === null || $user->hasPermission($spec->permission);
    }

    /** @return array<string, NotificationRule> "olay|kanal" => kural (kullanıcının rolü için) */
    private function rules(User $user): array
    {
        return NotificationRule::query()
            ->where('audience_type', NotificationRule::TYPE_ROLE)
            ->where('audience_role', $user->role->value)
            ->get()
            ->keyBy(fn (NotificationRule $rule): string => $rule->event->value.'|'.$rule->channel->value)
            ->all();
    }

    /** @return array<string, UserNotificationPreference> "olay|kanal" => geçersiz kılma */
    private function overrides(User $user): array
    {
        return UserNotificationPreference::query()
            ->where('user_id', $user->getKey())
            ->get()
            ->keyBy(fn (UserNotificationPreference $row): string => $row->event.'|'.$row->channel)
            ->all();
    }
}
