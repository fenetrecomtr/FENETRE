<?php

namespace App\Services\Support;

use App\Auth\Permission;
use App\Enums\Support\MessageAuthorType;
use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
use App\Enums\Support\RuleEvent;
use App\Enums\Support\SupportNotificationEvent;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Installation;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportMessage;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportQueueMember;
use App\Models\Support\SupportTag;
use App\Models\Support\Ticket;
use App\Models\Support\TicketFollower;
use App\Models\User;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Exceptions\InvalidTicketTransition;
use App\Services\Support\Exceptions\SenderBlocked;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\Notifications\SupportNotifier;
use App\Services\Support\Rules\RuleContext;
use App\Services\Support\Rules\RuleEngine;
use App\Services\Support\Rules\RuleOutcome;
use App\Services\Support\Sla\BusinessHoursProvider;
use App\Services\Support\Sla\SlaScheduler;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Talepler üzerindeki TEK yazıcı. Panel, Livewire, API ve e-posta kanalı hepsi buradan geçer; böylece durum makinesi,
 * SLA, atama, bildirim ve günlük tek yerde kalır. Her değişiklik bir işlem içinde, talep satırı kilitliyken yapılır
 * ve `version` değerini artırır.
 */
class TicketService
{
    /** Talebi müşteri adına bir ajanın kaydettiği kanallar: gönderen doğrulanmış sayılır ve "talebiniz alındı" yanıtı gitmez. */
    private const AGENT_RECORDED_CHANNELS = [TicketChannel::Panel, TicketChannel::Phone, TicketChannel::Whatsapp];

    /** Birleştirme zincirinde en çok izlenecek derinlik. */
    private const MAX_MERGE_DEPTH = 5;

    public function __construct(
        private readonly TicketNumberGenerator $numbers,
        private readonly SlaScheduler $sla,
        private readonly AssignmentEngine $assignment,
        private readonly RuleEngine $rules,
        private readonly SpamGuard $spam,
        private readonly ContextResolver $context,
        private readonly EmailSanitizer $sanitizer,
        private readonly BusinessHoursProvider $businessHours,
        private readonly SupportNotifier $notifier,
        private readonly AutoResponderGuard $autoResponders,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Açma ve iletiler
    |--------------------------------------------------------------------------
    */

    /**
     * Yeni talep açar: engel/spam denetimi, bağlam, kuyruk, numara, SLA, ilk ileti, kurallar, atama, bildirim.
     * Aynı `idempotencyKey` ile tekrar çağrılırsa mevcut talebi döndürür.
     *
     * @throws SenderBlocked
     * @throws TicketOperationRejected
     */
    public function open(OpenTicketData $data, ?User $actor = null): Ticket
    {
        if ($data->idempotencyKey !== null && ($existing = Ticket::query()->where('idempotency_key', $data->idempotencyKey)->first()) !== null) {
            return $existing;
        }

        if ($this->spam->isBlocked($data->requesterEmail, $data->ip)) {
            throw SenderBlocked::make();
        }

        try {
            return DB::transaction(fn (): Ticket => $this->createTicket($data, $actor));
        } catch (UniqueConstraintViolationException $exception) {
            // Eşzamanlı çift gönderim: kazanan talebi döndür.
            if ($data->idempotencyKey !== null && ($existing = Ticket::query()->where('idempotency_key', $data->idempotencyKey)->first()) !== null) {
                return $existing;
            }

            throw $exception;
        }
    }

    /** Ajanın müşteriye görünen yanıtı. `$awaitCustomer`: gönder ve müşteriyi bekle (`pending`). */
    public function reply(Ticket $ticket, MessageData $message, User $agent, bool $awaitCustomer = false): SupportMessage
    {
        $created = $this->perform($ticket, function (Ticket $locked) use ($message, $agent, $awaitCustomer): SupportMessage {
            $this->guardWritable($locked);

            if ($locked->status === TicketStatus::Resolved) {
                $this->transition($locked, TicketStatus::Open, $agent);
            }

            $created = $this->writeMessage($locked, MessageKind::Reply, MessageDirection::Outbound, MessageAuthorType::Agent, $agent, $message);

            $locked->first_responded_at ??= now();
            $locked->last_agent_message_at = now();

            if ($locked->status === TicketStatus::New) {
                $this->transition($locked, TicketStatus::Open, $agent);
            }

            if ($awaitCustomer && $locked->status !== TicketStatus::Pending) {
                $this->transition($locked, TicketStatus::Pending, $agent);
            }

            return $created;
        });

        $this->notify(SupportNotificationEvent::AgentReplied, $ticket, ['message_id' => $created->getKey()]);

        return $created;
    }

    /** İç not: müşteriye görünmez, SLA etkilemez. */
    public function addNote(Ticket $ticket, string $body, User $agent): SupportMessage
    {
        return $this->perform($ticket, fn (Ticket $locked): SupportMessage => $this->writeMessage(
            $locked, MessageKind::Note, MessageDirection::Internal, MessageAuthorType::Agent, $agent, new MessageData($body, channel: TicketChannel::Panel),
        ));
    }

    /**
     * Müşteriden gelen ileti (e-posta, portal, ERP). Yeniden açma ve takip bileti kuralları burada uygulanır:
     * birleştirilmiş talepteki ileti hedefe yönlenir; `closed` veya yeniden açma penceresi dışındaki `resolved`
     * talep için yeni bir takip talebi açılır. Dönen iletinin `ticket`'ı iletinin gerçekten düştüğü taleptir.
     */
    public function receiveCustomerMessage(Ticket $ticket, MessageData $message): SupportMessage
    {
        $ticket = $this->followMergeChain($ticket);

        if ($this->needsFollowUp($ticket)) {
            return $this->openFollowUp($ticket, $message)->messages()->firstOrFail();
        }

        $created = $this->perform($ticket, function (Ticket $locked) use ($message): ?SupportMessage {
            // Kilitsiz okumadan sonra talep kapanmış ya da birleştirilmiş olabilir: ileti kalıcı talebe yazılmaz.
            if ($locked->status->isTerminal() || $this->needsFollowUp($locked)) {
                return null;
            }

            $created = $this->writeMessage($locked, MessageKind::Reply, MessageDirection::Inbound, MessageAuthorType::Requester, null, $message, $locked->requester_name, $locked->requester_email);
            $locked->last_customer_message_at = now();

            if (in_array($locked->status, [TicketStatus::Pending, TicketStatus::OnHold, TicketStatus::Resolved], true)) {
                $this->transition($locked, TicketStatus::Open, null);
            }

            $outcome = $this->rules->evaluate(RuleEvent::CustomerReply, $this->ruleContext($locked, $message->body));
            $this->applyOutcome($locked, $outcome, null);

            return $created;
        });

        if ($created === null) {
            // Güncel durumla (birleştirme zinciri, takip talebi) yeniden karar verilir.
            return $this->receiveCustomerMessage($ticket, $message);
        }

        $this->notify(SupportNotificationEvent::CustomerReplied, $ticket, ['message_id' => $created->getKey()]);

        return $created;
    }

    /*
    |--------------------------------------------------------------------------
    | Durum
    |--------------------------------------------------------------------------
    */

    /**
     * Durumu değiştirir; yalnız durum makinesinin izin verdiği geçişler kabul edilir.
     * `merged` buradan verilemez (bkz. `TicketMergeService`); `closed` yalnız `resolved`'dan gelir.
     *
     * @throws InvalidTicketTransition
     */
    public function changeStatus(Ticket $ticket, TicketStatus $target, ?User $actor = null): Ticket
    {
        if ($target === TicketStatus::Merged) {
            throw TicketOperationRejected::because('support.errors.use_merge');
        }

        return $this->mutate($ticket, fn (Ticket $locked) => $this->transition($locked, $target, $actor));
    }

    public function resolve(Ticket $ticket, ?User $actor = null): Ticket
    {
        $resolved = $this->changeStatus($ticket, TicketStatus::Resolved, $actor);
        $this->notify(SupportNotificationEvent::TicketResolved, $resolved);

        return $resolved;
    }

    public function reopen(Ticket $ticket, ?User $actor = null): Ticket
    {
        return $this->changeStatus($ticket, TicketStatus::Open, $actor);
    }

    public function close(Ticket $ticket, ?User $actor = null): Ticket
    {
        return $this->changeStatus($ticket, TicketStatus::Closed, $actor);
    }

    /** Önceliği değiştirir ve SLA vadelerini yeni hedefe göre yeniden hesaplar. */
    public function changePriority(Ticket $ticket, TicketPriority $priority, ?User $actor = null): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($priority, $actor): void {
            $this->guardWritable($locked);

            if ($locked->priority === $priority) {
                return;
            }

            $from = $locked->priority;
            $locked->priority = $priority;
            $this->sla->reschedule($locked);
            TicketActivity::record($locked, 'priority_changed', $actor, ['from' => $from->value, 'to' => $priority->value]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Atama, kuyruk, sınıflandırma
    |--------------------------------------------------------------------------
    */

    /**
     * Talebi bir ajana atar (null: atamayı kaldırır). Atanan etkin olmalı, kuyruk üyesi ve müsait olmalı,
     * `tickets.update` iznine ve boş kapasiteye sahip olmalıdır.
     */
    public function assign(Ticket $ticket, ?User $assignee, ?User $actor = null): Ticket
    {
        $changed = false;

        $result = $this->mutate($ticket, function (Ticket $locked) use ($assignee, $actor, &$changed): void {
            $this->guardWritable($locked);

            if ($assignee !== null) {
                $this->guardAssignable($locked, $assignee);
            }

            $changed = $locked->assignee_id !== $assignee?->getKey();

            if (! $changed) {
                return;
            }

            $locked->assignee_id = $assignee?->getKey();

            if ($assignee !== null) {
                SupportQueueMember::query()->where('queue_id', $locked->queue_id)->where('user_id', $assignee->getKey())->update(['last_assigned_at' => now()]);

                if ($locked->status === TicketStatus::New) {
                    $this->transition($locked, TicketStatus::Open, $actor);
                }
            }
        });

        if ($changed && $assignee !== null && ! $assignee->is($actor)) {
            $this->notify(SupportNotificationEvent::TicketAssigned, $result, ['assignee_id' => $assignee->getKey()]);
        }

        return $result;
    }

    /** Talebi başka bir kuyruğa taşır; atanan yeni kuyruğun üyesi değilse atama kaldırılır, SLA yeniden hesaplanır. */
    public function moveToQueue(Ticket $ticket, SupportQueue $queue, ?User $actor = null): Ticket
    {
        if (! $queue->is_active) {
            throw TicketOperationRejected::because('support.errors.queue_inactive');
        }

        return $this->mutate($ticket, function (Ticket $locked) use ($queue, $actor): void {
            $this->guardWritable($locked);

            if ($locked->queue_id === $queue->getKey()) {
                return;
            }

            $from = $locked->queue_id;
            $locked->queue_id = $queue->getKey();
            $locked->setRelation('queue', $queue);

            if ($locked->assignee_id !== null && ! $queue->members()->whereKey($locked->assignee_id)->exists()) {
                $locked->assignee_id = null;
            }

            $this->sla->reschedule($locked);
            TicketActivity::record($locked, 'queue_changed', $actor, ['from' => $from, 'to' => $queue->getKey()]);

            if ($locked->assignee_id === null && ($picked = $this->assignment->pick($locked)) !== null) {
                $locked->assignee_id = $picked->getKey();
            }
        });
    }

    /** Kategoriyi değiştirir; değişiklik zaman çizelgesine `category_changed` olarak yazılır. */
    public function setCategory(Ticket $ticket, ?SupportCategory $category, ?User $actor = null): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($category, $actor): void {
            $this->guardWritable($locked);

            $from = $locked->category_id;
            $to = $category?->getKey();

            if ($from === $to) {
                return;
            }

            $locked->category_id = $to;

            TicketActivity::record($locked, 'category_changed', $actor, ['from' => $from, 'to' => $to]);
        });
    }

    /**
     * Etiketleri verilen adlarla eşitler (olmayanlar oluşturulur, küçük harfe normalize edilir).
     *
     * @param  list<string>  $names
     */
    public function syncTags(Ticket $ticket, array $names, ?User $actor = null): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($names, $actor): void {
            $this->guardWritable($locked);

            $ids = collect($names)
                ->map(fn (string $name): string => SupportTag::normalize($name))
                ->filter()
                ->unique()
                ->map(fn (string $name): int => SupportTag::query()->firstOrCreate(['name' => $name])->getKey());

            $changes = $locked->tags()->sync($ids->all());

            if (array_filter($changes) !== []) {
                TicketActivity::record($locked, 'tags_changed', $actor, ['attached' => count($changes['attached']), 'detached' => count($changes['detached'])]);
                $locked->touch();
            }
        });
    }

    /** Ajan izleyici (bildirim alır) ekler. */
    public function addFollowerUser(Ticket $ticket, User $user): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($user): void {
            $this->guardWritable($locked);
            TicketFollower::query()->firstOrCreate(['ticket_id' => $locked->getKey(), 'user_id' => $user->getKey()]);
        });
    }

    /** E-posta ile CC alıcısı ekler (müşteri yanıtlarının kopyası gider). */
    public function addFollowerEmail(Ticket $ticket, string $email, ?string $name = null): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($email, $name): void {
            $this->guardWritable($locked);
            TicketFollower::query()->firstOrCreate(
                ['ticket_id' => $locked->getKey(), 'email' => mb_strtolower(trim($email))],
                ['name' => $name],
            );
        });
    }

    public function removeFollower(Ticket $ticket, TicketFollower $follower): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($follower): void {
            $locked->followers()->whereKey($follower->getKey())->delete();
        });
    }

    /** Ajanın yanıta eklediği bilgi bankası makalesini talebe bağlar (aynı makale ikinci kez bağlanmaz). */
    public function linkArticle(Ticket $ticket, int $cmsEntryId, ?User $actor = null): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($cmsEntryId, $actor): void {
            $this->guardWritable($locked);

            $inserted = DB::table('support_ticket_articles')->insertOrIgnore([
                'ticket_id' => $locked->getKey(),
                'cms_entry_id' => $cmsEntryId,
                'linked_by' => $actor?->getKey(),
                'created_at' => now(),
            ]);

            if ($inserted > 0) {
                TicketActivity::record($locked, 'article_linked', $actor, ['cms_entry_id' => $cmsEntryId]);
                $locked->touch();
            }
        });
    }

    /** Müşteri/irtibat/kurulum bağını elle kurar; irtibat ve kurulum seçilen müşteriye ait olmalıdır. */
    public function linkCustomer(Ticket $ticket, ?Customer $customer, ?CustomerContact $contact = null, ?Installation $installation = null, ?User $actor = null): Ticket
    {
        if ($customer !== null && (($contact !== null && $contact->customer_id !== $customer->getKey()) || ($installation !== null && $installation->customer_id !== $customer->getKey()))) {
            throw TicketOperationRejected::because('support.errors.context_mismatch');
        }

        return $this->mutate($ticket, function (Ticket $locked) use ($customer, $contact, $installation, $actor): void {
            $this->guardWritable($locked);
            $locked->customer_id = $customer?->getKey();
            $locked->contact_id = $customer !== null ? $contact?->getKey() : null;
            $locked->installation_id = $customer !== null ? $installation?->getKey() : null;

            if ($locked->isDirty('customer_id')) {
                TicketActivity::record($locked, 'customer_linked', $actor, ['customer_id' => $customer?->getKey()]);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Spam ve silme
    |--------------------------------------------------------------------------
    */

    public function markSpam(Ticket $ticket, ?User $actor = null): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($actor): void {
            $locked->is_spam = true;
            TicketActivity::record($locked, 'marked_spam', $actor);
        });
    }

    public function unmarkSpam(Ticket $ticket, ?User $actor = null): Ticket
    {
        return $this->mutate($ticket, function (Ticket $locked) use ($actor): void {
            $locked->is_spam = false;
            $locked->spam_score = null;
            TicketActivity::record($locked, 'unmarked_spam', $actor);
        });
    }

    /** Çöpe atar (soft delete). Yalnız spam veya kapalı talepler silinebilir; iletiler asla silinmez. */
    public function softDelete(Ticket $ticket, ?User $actor = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor): Ticket {
            // Diğer yazıcılar gibi satır kilidi altında çalışır; koşul kilitli kayıtta yeniden denetlenir.
            $locked = Ticket::query()->withTrashed()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->is_spam && $locked->status !== TicketStatus::Closed) {
                throw TicketOperationRejected::because('support.errors.delete_restricted');
            }

            $this->bumpVersion($locked);
            TicketActivity::record($locked, 'deleted', $actor);
            $locked->delete();

            $ticket->setRawAttributes($locked->getAttributes(), true);

            return $ticket;
        });
    }

    public function restore(Ticket $ticket, ?User $actor = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor): Ticket {
            $locked = Ticket::query()->withTrashed()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $this->bumpVersion($locked);
            $locked->restore();
            TicketActivity::record($locked, 'restored', $actor);

            $ticket->setRawAttributes($locked->getAttributes(), true);

            return $ticket;
        });
    }

    /** Çöpe atma/geri alma `touchAndSave` üzerinden geçmediğinden sürüm elle artırılır. */
    private function bumpVersion(Ticket $ticket): void
    {
        $ticket->forceFill(['version' => $ticket->version + 1])->saveQuietly();
    }

    /*
    |--------------------------------------------------------------------------
    | İç işleyiş
    |--------------------------------------------------------------------------
    */

    private function createTicket(OpenTicketData $data, ?User $actor): Ticket
    {
        $queue = $this->resolveQueue($data);
        $category = $data->categoryId !== null ? SupportCategory::query()->find($data->categoryId) : null;
        $verified = $data->senderVerified || $data->customerId !== null || in_array($data->channel, self::AGENT_RECORDED_CHANNELS, true);
        $linked = match (true) {
            $data->customerId !== null => ['customer_id' => $data->customerId, 'contact_id' => $data->contactId],
            // Doğrulanmamış e-postadan otomatik müşteri bağı kurulmaz; ajan önerilen eşleşmeyi panelde görür ve elle bağlar.
            $verified => $this->context->fromEmail($data->requesterEmail),
            default => ['customer_id' => null, 'contact_id' => null],
        };

        $body = $this->cleanText($data->body);
        $score = $this->spam->score($data->subject, $body);
        $now = now();

        $ticket = new Ticket;
        $ticket->forceFill([
            'ticket_no' => $this->numbers->next(),
            'idempotency_key' => $data->idempotencyKey,
            'subject' => $this->cleanLine($data->subject),
            'type' => $data->type,
            'status' => TicketStatus::New,
            'priority' => $data->priority ?? $category->default_priority ?? TicketPriority::Normal,
            'channel' => $data->channel,
            'queue_id' => $queue->getKey(),
            'category_id' => $category?->getKey(),
            'customer_id' => $linked['customer_id'],
            'contact_id' => $linked['contact_id'],
            'installation_id' => $data->installationId,
            'license_id' => $data->licenseId,
            'requester_name' => $this->cleanLine($data->requesterName),
            'requester_email' => mb_strtolower(trim($data->requesterEmail)),
            'requester_locale' => $data->locale,
            'sender_verified' => $verified,
            'reported_version' => $data->reportedVersion,
            'reported_domain' => $data->reportedDomain,
            'follow_up_of_id' => $data->followUpOfId,
            'version' => 1,
            'is_spam' => $this->spam->isSpam($score),
            'spam_score' => $score,
            'last_customer_message_at' => $now,
            'last_activity_at' => $now,
            'created_at' => $now,
        ]);
        $ticket->setRelation('queue', $queue);

        $this->sla->schedule($ticket, $data->planId);
        $ticket->save();

        $this->writeMessage($ticket, MessageKind::Reply, MessageDirection::Inbound, MessageAuthorType::Requester, null, new MessageData(
            $body,
            $data->bodyHtml,
            $data->channel,
            $ticket->requester_name,
            $ticket->requester_email,
            $data->emailMessageId,
        ));
        $ticket->save();

        if ($ticket->is_spam) {
            return $ticket;
        }

        $outcome = $this->rules->evaluate(RuleEvent::Created, $this->ruleContext($ticket, $body, $data->planId, $data->licenseStatus));
        $this->applyOutcome($ticket, $outcome, $actor);

        $this->assignOnOpen($ticket);

        TicketActivity::record($ticket, 'opened', $actor, ['channel' => $ticket->channel->value, 'rules' => $outcome->matchedRuleIds]);

        if (! $ticket->is_spam) {
            $this->notifyOpened($ticket, $outcome);
        }

        return $ticket;
    }

    private function resolveQueue(OpenTicketData $data): SupportQueue
    {
        $queue = null;

        if ($data->queueId !== null) {
            $queue = SupportQueue::query()->where('is_active', true)->find($data->queueId);
        }

        if ($queue === null && $data->categoryId !== null) {
            $queue = SupportCategory::query()->find($data->categoryId)?->defaultQueue;
        }

        $queue ??= SupportQueue::query()->where('is_default', true)->where('is_active', true)->first();

        return $queue ?? throw TicketOperationRejected::because('support.errors.no_queue');
    }

    /** Kural motoru açık bir atama bildirmediyse kuyruk stratejisiyle ajan seçer. */
    private function assignOnOpen(Ticket $ticket): void
    {
        if ($ticket->assignee_id === null) {
            $picked = $this->assignment->pick($ticket);

            if ($picked !== null) {
                $ticket->assignee_id = $picked->getKey();
            }
        }

        if ($ticket->assignee_id !== null && $ticket->status === TicketStatus::New) {
            $ticket->status = TicketStatus::Open;
        }

        $this->touchAndSave($ticket);
    }

    private function notifyOpened(Ticket $ticket, RuleOutcome $outcome): void
    {
        if ($ticket->assignee_id !== null) {
            $this->notify(SupportNotificationEvent::TicketAssigned, $ticket, ['assignee_id' => $ticket->assignee_id]);
        } else {
            $this->notify(SupportNotificationEvent::NewTicketInQueue, $ticket);
        }

        $agentRecorded = in_array($ticket->channel, self::AGENT_RECORDED_CHANNELS, true);

        if ($outcome->sendAcknowledgement !== false && ! $agentRecorded && $this->mayAcknowledge($ticket)) {
            $this->notify(SupportNotificationEvent::TicketOpenedAcknowledgement, $ticket);
        }
    }

    /**
     * Otomatik "talebiniz alındı" yanıtı gönderilebilir mi? Doğrulanmamış e-posta gönderenine yanıt gitmez (sahte `From`
     * ile üçüncü kişiye posta yağdırma/backscatter), ayrıca aynı adrese saatte en çok bir otomatik yanıt gider.
     */
    private function mayAcknowledge(Ticket $ticket): bool
    {
        if ($ticket->channel === TicketChannel::Email && ! $ticket->sender_verified && ! config('support.autoresponder.acknowledge_unverified_email')) {
            return false;
        }

        return $this->autoResponders->allow($ticket->requester_email);
    }

    /** Kural sonucunu talebe uygular (kaydetme çağıranın işidir). Geçersiz/uygunsuz eylemler sessizce atlanır. */
    private function applyOutcome(Ticket $ticket, RuleOutcome $outcome, ?User $actor): void
    {
        if (! $outcome->matched()) {
            return;
        }

        if ($outcome->queueId !== null && ($queue = SupportQueue::query()->where('is_active', true)->find($outcome->queueId)) !== null && $queue->getKey() !== $ticket->queue_id) {
            $ticket->queue_id = $queue->getKey();
            $ticket->setRelation('queue', $queue);
        }

        if ($outcome->priority !== null) {
            $ticket->priority = $outcome->priority;
        }

        if ($outcome->categoryId !== null && SupportCategory::query()->whereKey($outcome->categoryId)->exists()) {
            $ticket->category_id = $outcome->categoryId;
        }

        if ($outcome->type !== null) {
            $ticket->type = $outcome->type;
        }

        if ($outcome->markSpam) {
            $ticket->is_spam = true;
        }

        if ($outcome->status !== null && $ticket->status->canTransitionTo($outcome->status)) {
            $this->transition($ticket, $outcome->status, $actor);
        }

        if ($ticket->isDirty(['queue_id', 'priority'])) {
            $this->sla->reschedule($ticket);
        }

        if ($outcome->assignUserId !== null && ($user = User::query()->find($outcome->assignUserId)) !== null && $this->canBeAssigned($ticket, $user)) {
            $ticket->assignee_id = $user->getKey();
        }

        foreach ($outcome->followerUserIds as $userId) {
            if (User::query()->whereKey($userId)->exists()) {
                TicketFollower::query()->firstOrCreate(['ticket_id' => $ticket->getKey(), 'user_id' => $userId]);
            }
        }

        if ($outcome->tags !== []) {
            $ids = array_map(fn (string $name): int => SupportTag::query()->firstOrCreate(['name' => SupportTag::normalize($name)])->getKey(), $outcome->tags);
            $ticket->tags()->syncWithoutDetaching($ids);
        }

        foreach ($outcome->notes as $note) {
            $this->writeMessage($ticket, MessageKind::Note, MessageDirection::Internal, MessageAuthorType::System, null, new MessageData($note, channel: TicketChannel::Panel), __('support.system_author'));
        }
    }

    /**
     * Kilitli bir kopya üzerinde değişiklik yapar: sürüm artar, kaydedilir, verilen nesne güncellenir.
     *
     * @param  Closure(Ticket): void  $callback
     */
    private function mutate(Ticket $ticket, Closure $callback): Ticket
    {
        $this->perform($ticket, $callback);

        return $ticket;
    }

    /**
     * `mutate` ile aynıdır ama geri çağırmanın sonucunu döndürür.
     *
     * @template T
     *
     * @param  Closure(Ticket): T  $callback
     * @return T
     */
    private function perform(Ticket $ticket, Closure $callback): mixed
    {
        return DB::transaction(function () use ($ticket, $callback): mixed {
            $locked = Ticket::query()->withTrashed()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
            $locked->loadMissing('queue');

            $result = $callback($locked);
            $this->touchAndSave($locked);

            $ticket->setRawAttributes($locked->getAttributes(), true);
            $ticket->setRelations([]);

            return $result;
        });
    }

    private function touchAndSave(Ticket $ticket): void
    {
        if ($ticket->isDirty()) {
            $ticket->version = ($ticket->getOriginal('version') ?? $ticket->version) + 1;
            $ticket->last_activity_at = now();
            $ticket->save();
        }
    }

    /**
     * Durum geçişi ve SLA yan etkileri (duraklatma, çözüm/kapanış zamanı, yeniden açma sayacı).
     *
     * @throws InvalidTicketTransition
     */
    private function transition(Ticket $ticket, TicketStatus $target, ?User $actor): void
    {
        $from = $ticket->status;

        if ($from === $target) {
            return;
        }

        if (! $from->canTransitionTo($target)) {
            throw InvalidTicketTransition::between($from, $target);
        }

        // Anonim talep yeniden açılamaz (kimliksiz yazışma olurdu); yalnız kapatılabilir.
        if ($ticket->anonymized_at !== null && ! $target->isTerminal()) {
            throw TicketOperationRejected::because('support.errors.ticket_locked');
        }

        $now = now();

        if ($from->pausesSla()) {
            $this->sla->resume($ticket, $now);
        }

        if ($target->pausesSla()) {
            $this->sla->pause($ticket, $now);
        }

        if ($from === TicketStatus::Resolved && $target === TicketStatus::Open) {
            $ticket->reopened_count++;
            $ticket->closed_at = null;
            $this->sla->restartResolution($ticket, $now);
        }

        if ($target === TicketStatus::Resolved) {
            $ticket->resolved_at = $now;
        }

        if ($target === TicketStatus::Closed) {
            $ticket->closed_at = $now;
        }

        $ticket->status = $target;

        TicketActivity::record($ticket, 'status_changed', $actor, ['from' => $from->value, 'to' => $target->value]);
    }

    /** Kapalı (terminal), birleştirilmiş, anonimleştirilmiş ve çöpteki talepler değiştirilemez; toplu eylemler de bu denetimle atlanır. */
    private function guardWritable(Ticket $ticket): void
    {
        if ($ticket->status->isTerminal() || $ticket->anonymized_at !== null || $ticket->trashed()) {
            throw TicketOperationRejected::because('support.errors.ticket_locked');
        }
    }

    private function guardAssignable(Ticket $ticket, User $assignee): void
    {
        if (! $this->canBeAssigned($ticket, $assignee)) {
            throw TicketOperationRejected::because('support.errors.assignee_not_eligible');
        }
    }

    /** Etkin, kuyruk üyesi, müsait, izinli ve (zaten kendisinde değilse) kapasitesi olan kullanıcı mı? */
    private function canBeAssigned(Ticket $ticket, User $user): bool
    {
        if (! $user->is_active || $user->trashed() || ! $user->hasPermission(Permission::TicketsUpdate)) {
            return false;
        }

        $member = SupportQueueMember::query()->where('queue_id', $ticket->queue_id)->where('user_id', $user->getKey())->first();

        if ($member === null || ! $member->is_available) {
            return false;
        }

        $max = $member->max_open_tickets;

        if ($max === null || $ticket->assignee_id === $user->getKey()) {
            return true;
        }

        $open = Ticket::query()->where('assignee_id', $user->getKey())->whereIn('status', TicketStatus::openValues())->count();

        return $open < $max;
    }

    private function writeMessage(Ticket $ticket, MessageKind $kind, MessageDirection $direction, MessageAuthorType $authorType, ?User $author, MessageData $data, ?string $authorName = null, ?string $authorEmail = null): SupportMessage
    {
        $html = $data->bodyHtml !== null && trim($data->bodyHtml) !== '' ? $this->sanitizer->sanitize($data->bodyHtml) : null;
        $text = $this->cleanText($data->body !== '' ? $data->body : $this->sanitizer->toPlainText((string) $data->bodyHtml));

        $message = new SupportMessage;
        $message->forceFill([
            'ticket_id' => $ticket->getKey(),
            'kind' => $kind,
            'direction' => $direction,
            'author_type' => $authorType,
            'author_user_id' => $author?->getKey(),
            'author_name' => $data->authorName ?? $authorName ?? $author->name ?? __('support.system_author'),
            'author_email' => $data->authorEmail ?? $authorEmail ?? $author->email,
            'channel' => $data->channel ?? $ticket->channel,
            'body_text' => $text,
            'body_html' => $html,
            'email_message_id' => $data->emailMessageId,
            'in_reply_to' => $data->inReplyTo,
            'email_references' => $data->emailReferences,
        ])->save();

        $ticket->message_count++;
        $ticket->last_activity_at = now();

        return $message;
    }

    /**
     * Tek satırlık alanlar (konu, ad) için satır sonu ve denetim karakterlerini atar: konu ve ad giden e-posta
     * başlıklarına girdiği için CR/LF taşıyan değer başlık enjeksiyonu olurdu. Geçersiz UTF-8 de elenir.
     */
    private function cleanLine(string $value): string
    {
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');

        return trim(preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $value) ?? '');
    }

    /** Denetim karakterlerini ve aşırı uzunluğu temizler; düz metindir, HTML olarak basılmaz. */
    private function cleanText(string $text): string
    {
        $text = str_replace("\0", '', $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? $text;

        return trim(mb_substr($text, 0, (int) config('support.lifecycle.max_body_length', 100000)));
    }

    private function ruleContext(Ticket $ticket, string $body, ?int $planId = null, ?string $licenseStatus = null): RuleContext
    {
        return RuleContext::forTicket($ticket, $body, $this->businessHours->current()->isOpenAt(now()), $planId ?? $ticket->slaPolicy?->plan_id, $licenseStatus);
    }

    private function followMergeChain(Ticket $ticket): Ticket
    {
        $depth = 0;

        while ($ticket->status === TicketStatus::Merged && $ticket->merged_into_id !== null && $depth++ < self::MAX_MERGE_DEPTH) {
            $ticket = Ticket::query()->withTrashed()->findOrFail($ticket->merged_into_id);
        }

        return $ticket;
    }

    /** Kapalı veya yeniden açma penceresini aşmış çözülmüş talebe gelen yanıt yeni takip talebi doğurur. */
    private function needsFollowUp(Ticket $ticket): bool
    {
        if ($ticket->status === TicketStatus::Closed) {
            return true;
        }

        $windowDays = (int) config('support.lifecycle.reopen_window_days', 14);

        return $ticket->status === TicketStatus::Resolved
            && $ticket->resolved_at !== null
            && $ticket->resolved_at->lt(Carbon::now()->subDays($windowDays));
    }

    private function openFollowUp(Ticket $previous, MessageData $message): Ticket
    {
        return $this->open(new OpenTicketData(
            subject: $previous->subject,
            body: $message->body,
            requesterName: $previous->requester_name,
            requesterEmail: $previous->requester_email,
            channel: $message->channel ?? $previous->channel,
            type: $previous->type,
            priority: $previous->priority,
            queueId: $previous->queue_id,
            categoryId: $previous->category_id,
            customerId: $previous->customer_id,
            contactId: $previous->contact_id,
            installationId: $previous->installation_id,
            // Lisans/plan/alan adı bağlamı taşınır; takip talebi de planın SLA hedefini ve lisans sahipliğini korur.
            planId: $previous->slaPolicy?->plan_id,
            licenseStatus: $previous->license?->status->value,
            locale: $previous->requester_locale,
            reportedVersion: $previous->reported_version,
            reportedDomain: $previous->reported_domain,
            bodyHtml: $message->bodyHtml,
            emailMessageId: $message->emailMessageId,
            followUpOfId: $previous->getKey(),
            licenseId: $previous->license_id,
            senderVerified: $previous->sender_verified,
        ));
    }

    /** @param array<string, mixed> $context */
    private function notify(SupportNotificationEvent $event, Ticket $ticket, array $context = []): void
    {
        DB::afterCommit(fn () => $this->notifier->notify($event, $ticket, $context));
    }
}
