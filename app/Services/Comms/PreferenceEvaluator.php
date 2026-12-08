<?php

namespace App\Services\Comms;

use App\Enums\Comms\Audience;
use App\Enums\Comms\DecisionReason;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use App\Enums\UserRole;
use App\Models\Comms\ContactPreference;
use App\Models\Comms\NotificationRule;
use App\Models\Comms\UserNotificationPreference;
use App\Models\User;
use App\Services\Comms\Digest\DigestPreference;
use Illuminate\Support\Collection;

/**
 * Bir alıcı için hangi kanalların açık olduğunu belirler.
 *
 * Sıra: alıcı etkin mi -> yönetici izni -> sistem kuralı (matris) -> kullanıcı geçersiz kılması (kilitli değilse)
 * -> kritik olay aşması -> adres var mı -> abonelik tercihi (kapatılabilir kategoriler) -> bastırma listesi.
 * Kritik ciddiyetteki olaylar kural ve kullanıcı tercihlerini aşar; teslim edilemezlik (adres yok/bastırılmış) aşılamaz.
 */
class PreferenceEvaluator
{
    public function __construct(
        private readonly SuppressionService $suppressions,
        private readonly DigestPreference $digests,
    ) {}

    /**
     * @param  bool  $explicit  Alıcı çağıran tarafından açıkça verildi (yönetici olmayan alıcıda "varsayılan kapalı" hücreler açık sayılır)
     * @return list<Decision>
     */
    public function decide(NotificationEvent $event, Recipient $recipient, bool $explicit = false): array
    {
        $spec = $event->spec();
        $rules = $this->rules($event, $recipient);
        $overrides = $this->overrides($event, $recipient);
        $decisions = [];

        foreach ($spec->channelsFor($recipient->audience) as $channel) {
            $decisions[$channel->value] = $this->decideChannel($event, $recipient, $channel, $rules, $overrides, $explicit);
        }

        // Canlı yayın, panel bildirimiyle birlikte çalışır: o kapalıysa yayın da gitmez.
        if (isset($decisions['broadcast']) && $decisions['broadcast']->allowed) {
            $database = $decisions['database'] ?? null;

            if (! config('comms.dispatch.broadcast') || $database === null || ! $database->allowed) {
                $decisions['broadcast'] = new Decision(MessageChannel::Broadcast, false, DecisionReason::ChannelUnsupported);
            }
        }

        return array_values($decisions);
    }

    /**
     * İzinli kanallar.
     *
     * @return list<MessageChannel>
     */
    public function allowedChannels(NotificationEvent $event, Recipient $recipient, bool $explicit = false): array
    {
        return array_values(array_map(
            fn (Decision $decision): MessageChannel => $decision->channel,
            array_filter($this->decide($event, $recipient, $explicit), fn (Decision $decision): bool => $decision->allowed),
        ));
    }

    /**
     * @param  Collection<string, NotificationRule>  $rules
     * @param  Collection<string, UserNotificationPreference>  $overrides
     */
    private function decideChannel(NotificationEvent $event, Recipient $recipient, MessageChannel $channel, Collection $rules, Collection $overrides, bool $explicit): Decision
    {
        $spec = $event->spec();
        $deny = fn (DecisionReason $reason): Decision => new Decision($channel, false, $reason);

        if (! $channel->isOutbound() && ! $recipient->isUser()) {
            return $deny(DecisionReason::ChannelUnsupported);
        }

        $user = $recipient->model instanceof User ? $recipient->model : null;

        $rule = $rules[$channel->value] ?? null;
        $locked = $spec->isLocked($recipient->audience) || ($rule->is_locked ?? false);

        // Zorunlu (kilitli) güvenlik/hesap iletileri pasif hesaba da gider (örn. parola sıfırlama, e-posta değişikliği bildirimi).
        if ($user !== null && ! $user->is_active && ! $locked) {
            return $deny(DecisionReason::InactiveRecipient);
        }

        if ($user !== null && $recipient->audience === Audience::Staff && ! $this->staffEligible($event, $user)) {
            return $deny(DecisionReason::PermissionMissing);
        }

        $enabled = $rule->is_enabled ?? ($spec->isDefaultEnabled($recipient->audience, $channel) || ($explicit && $user === null));
        $reason = DecisionReason::Allowed;

        if (! $locked && $user !== null && $overrides->has($channel->value)) {
            $enabled = $overrides->get($channel->value)->is_enabled;
            $reason = $enabled ? DecisionReason::Allowed : DecisionReason::UserDisabled;
        }

        if ($spec->severity === NotificationSeverity::Critical && in_array($channel, $spec->channelsFor($recipient->audience), true)) {
            $enabled = true;
            $reason = DecisionReason::Forced;
        }

        if (! $enabled) {
            return $deny($reason === DecisionReason::UserDisabled ? $reason : DecisionReason::RuleDisabled);
        }

        if ($channel->isOutbound()) {
            $address = $recipient->addressFor($channel);

            if ($address === null) {
                return $deny(DecisionReason::NoAddress);
            }

            // Günlük özeti seçen yönetici, düşük ciddiyetli olayın e-postasını anında değil özet içinde alır (panel kaydı yine düşer).
            if ($channel === MessageChannel::Mail && $user !== null && $spec->severity === NotificationSeverity::Info
                && $recipient->audience === Audience::Staff && $this->digests->applies($user)) {
                return $deny(DecisionReason::Digested);
            }

            if ($denied = $this->subscriptionDenial($event, $recipient, $channel)) {
                return $deny($denied);
            }

            if ($this->suppressions->isSuppressed($channel, $address, $spec->category)) {
                return $deny(DecisionReason::Suppressed);
            }
        }

        return new Decision($channel, true, $reason);
    }

    /** Yönetici kitlesi: rol sınırı ve izin birlikte aranır. */
    private function staffEligible(NotificationEvent $event, User $user): bool
    {
        $spec = $event->spec();

        if ($spec->roles !== [] && ! in_array($user->role, $spec->roles, true)) {
            return false;
        }

        return $spec->permission === null || $user->hasPermission($spec->permission);
    }

    /** Kapatılabilir kategorilerde alıcının aboneliği: pazarlama onay ister, ürün bildirimi çıkış yapılmadıkça gider. */
    private function subscriptionDenial(NotificationEvent $event, Recipient $recipient, MessageChannel $channel): ?DecisionReason
    {
        $category = $event->spec()->category;

        if ($recipient->isUser() || ! ($category->isUnsubscribable() || $category->requiresOptIn())) {
            return null;
        }

        $rows = collect($recipient->preferenceKeys())->flatMap(
            fn (array $key) => ContactPreference::query()
                ->where('contact_type', $key[0])
                ->where('contact_id', $key[1])
                ->where('category', $category->value)
                ->where('channel', $channel->value)
                ->get(),
        );

        if ($category->requiresOptIn()) {
            return $rows->contains(fn (ContactPreference $row): bool => $row->is_subscribed) ? null : DecisionReason::OptInMissing;
        }

        return $rows->contains(fn (ContactPreference $row): bool => ! $row->is_subscribed) ? DecisionReason::Unsubscribed : null;
    }

    /** @return Collection<string, NotificationRule> Kanal değeri => sistem kuralı */
    private function rules(NotificationEvent $event, Recipient $recipient): Collection
    {
        $type = match ($recipient->audience) {
            Audience::Staff => NotificationRule::TYPE_ROLE,
            default => $recipient->audience->value,
        };

        if ($recipient->audience === Audience::User) {
            return collect();
        }

        return NotificationRule::query()
            ->where('event', $event->value)
            ->where('audience_type', $type)
            ->where('audience_role', $recipient->audience === Audience::Staff ? ($recipient->role instanceof UserRole ? $recipient->role->value : '') : '')
            ->get()
            ->keyBy(fn (NotificationRule $rule): string => $rule->channel->value);
    }

    /** @return Collection<string, UserNotificationPreference> */
    private function overrides(NotificationEvent $event, Recipient $recipient): Collection
    {
        if (! $recipient->model instanceof User) {
            return collect();
        }

        return UserNotificationPreference::query()
            ->where('user_id', $recipient->model->getKey())
            ->where('event', $event->value)
            ->get()
            ->keyBy('channel');
    }
}
