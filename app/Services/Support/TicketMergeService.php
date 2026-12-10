<?php

namespace App\Services\Support;

use App\Enums\Support\MessageAuthorType;
use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketStatus;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Exceptions\InvalidTicketTransition;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\Sla\SlaScheduler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Talep birleştirme ve bölme. İletiler ekle-yalnızdır; taşınırken yalnız `ticket_id` ve `original_ticket_id`
 * değişir (iletinin kendisi asla değiştirilmez/silinmez).
 */
class TicketMergeService
{
    public function __construct(
        private readonly TicketNumberGenerator $numbers,
        private readonly SlaScheduler $sla,
    ) {}

    /**
     * `$source` talebini `$target` içine birleştirir: iletiler, izleyiciler ve etiketler hedefe taşınır,
     * kaynak `merged` olur ve SLA'sı temizlenir; hedefin SLA'sında en erken vade kazanır.
     * Farklı istekçiler yalnız `$confirmDifferentRequester` ile (ajan onayı) birleştirilebilir.
     *
     * @throws TicketOperationRejected
     * @throws InvalidTicketTransition
     */
    public function merge(Ticket $source, Ticket $target, User $actor, bool $confirmDifferentRequester = false): Ticket
    {
        if ($source->is($target)) {
            throw TicketOperationRejected::because('support.errors.merge_same');
        }

        if ($target->status->isTerminal()) {
            throw TicketOperationRejected::because('support.errors.merge_target_terminal');
        }

        // Müşteri/lisans sınırı onayla da aşılamaz: ERP ve portal uçları iletileri talebe göre döndürür, taşıma başka
        // müşterinin yazışmasını bu talebin sahibine açardı.
        if ($this->ownersDiffer($source, $target)) {
            throw TicketOperationRejected::because('support.errors.merge_different_owner');
        }

        if ($source->requester_email !== $target->requester_email && ! $confirmDifferentRequester) {
            throw TicketOperationRejected::because('support.errors.merge_different_requester');
        }

        return DB::transaction(function () use ($source, $target, $actor): Ticket {
            // Kilit sırası kimliğe göredir: iki yönlü eşzamanlı birleştirmede kilitlenme olmaz.
            $locked = Ticket::query()->withTrashed()->whereIn('id', [$source->getKey(), $target->getKey()])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lockedSource = $locked[$source->getKey()];
            $lockedTarget = $locked[$target->getKey()];

            if (! $lockedSource->status->canTransitionTo(TicketStatus::Merged)) {
                throw InvalidTicketTransition::between($lockedSource->status, TicketStatus::Merged);
            }

            if ($lockedTarget->status->isTerminal()) {
                throw TicketOperationRejected::because('support.errors.merge_target_terminal');
            }

            // Çöpteki talep ne kaynak ne hedef olarak birleştirilebilir.
            if ($lockedSource->trashed() || $lockedTarget->trashed()) {
                throw TicketOperationRejected::because('support.errors.ticket_locked');
            }

            $moved = $this->moveMessages($lockedSource, $lockedTarget);

            $this->message($lockedTarget, __('support.merged_notice', ['number' => $lockedSource->ticket_no]));

            $this->mergeCollections($lockedSource, $lockedTarget);
            $this->mergeSla($lockedSource, $lockedTarget);

            $lockedTarget->message_count += $moved + 1;
            $lockedTarget->last_customer_message_at = $this->latest($lockedTarget->last_customer_message_at, $lockedSource->last_customer_message_at);
            $lockedTarget->last_agent_message_at = $this->latest($lockedTarget->last_agent_message_at, $lockedSource->last_agent_message_at);
            $lockedTarget->last_activity_at = now();
            $lockedTarget->version++;
            $lockedTarget->save();

            $lockedSource->status = TicketStatus::Merged;
            $lockedSource->merged_into_id = $lockedTarget->getKey();
            $lockedSource->message_count = 0;
            $lockedSource->last_activity_at = now();
            $lockedSource->version++;
            $lockedSource->save();

            TicketActivity::record($lockedSource, 'merged', $actor, ['into' => $lockedTarget->ticket_no, 'messages' => $moved]);
            TicketActivity::record($lockedTarget, 'merged_in', $actor, ['from' => $lockedSource->ticket_no]);

            $source->setRawAttributes($lockedSource->getAttributes(), true);
            $target->setRawAttributes($lockedTarget->getAttributes(), true);

            return $target;
        });
    }

    /** İki talep farklı (ikisi de bilinen) müşteriye ya da lisansa bağlıysa true. */
    private function ownersDiffer(Ticket $source, Ticket $target): bool
    {
        foreach (['customer_id', 'license_id'] as $column) {
            if ($source->{$column} !== null && $target->{$column} !== null && (int) $source->{$column} !== (int) $target->{$column}) {
                return true;
            }
        }

        return false;
    }

    /**
     * Seçilen müşteri iletisini yeni bir talebe böler. Müşteriye bildirim GİTMEZ; kuyruk, öncelik ve bağlam
     * kaynaktan alınır. Talebin tek/ilk iletisi bölünemez.
     *
     * @throws TicketOperationRejected
     */
    public function split(Ticket $ticket, SupportMessage $message, User $actor): Ticket
    {
        if ($message->ticket_id !== $ticket->getKey()
            || $message->kind !== MessageKind::Reply
            || $message->author_type !== MessageAuthorType::Requester) {
            throw TicketOperationRejected::because('support.errors.split_message_invalid');
        }

        if ($ticket->status->isTerminal()) {
            throw TicketOperationRejected::because('support.errors.ticket_locked');
        }

        return DB::transaction(function () use ($ticket, $message, $actor): Ticket {
            $source = Ticket::query()->lockForUpdate()->findOrFail($ticket->getKey());

            // Ön denetimler kilitsiz modelle yapıldı; kilit altında durum ve ileti sahipliği yeniden doğrulanır
            // (eşzamanlı birleştirme iletiyi başka talebe taşımış ya da talebi kapatmış olabilir).
            if ($source->status->isTerminal()) {
                throw TicketOperationRejected::because('support.errors.ticket_locked');
            }

            $stillOwned = SupportMessage::query()->whereKey($message->getKey())->where('ticket_id', $source->getKey())->lockForUpdate()->exists();

            if (! $stillOwned) {
                throw TicketOperationRejected::because('support.errors.split_message_invalid');
            }

            $isFirst = ! SupportMessage::query()->where('ticket_id', $source->getKey())->where('id', '<', $message->getKey())->exists();

            if ($isFirst) {
                throw TicketOperationRejected::because('support.errors.split_first_message');
            }

            $now = now();

            $new = new Ticket;
            $new->forceFill([
                'ticket_no' => $this->numbers->next(),
                'subject' => $source->subject,
                'type' => $source->type,
                'status' => TicketStatus::New,
                'priority' => $source->priority,
                'channel' => $message->channel,
                'queue_id' => $source->queue_id,
                'category_id' => $source->category_id,
                'customer_id' => $source->customer_id,
                'contact_id' => $source->contact_id,
                'installation_id' => $source->installation_id,
                'requester_name' => $message->author_name,
                'requester_email' => mb_strtolower((string) ($message->author_email ?? $source->requester_email)),
                'requester_locale' => $source->requester_locale,
                // Bölünen talep, kaynağın doğrulama durumunu miras alır (doğrulanmamış gönderen doğrulanmış sayılmaz).
                'sender_verified' => $source->sender_verified,
                'split_from_id' => $source->getKey(),
                'message_count' => 1,
                'last_customer_message_at' => $message->created_at,
                'last_activity_at' => $now,
                'version' => 1,
                'created_at' => $now,
            ]);
            $new->setRelation('queue', $source->queue);
            $this->sla->schedule($new, $source->slaPolicy?->plan_id);
            $new->save();

            DB::table('support_messages')->where('id', $message->getKey())->update([
                'ticket_id' => $new->getKey(),
                'original_ticket_id' => $message->original_ticket_id ?? $source->getKey(),
            ]);

            $source->message_count = max(0, $source->message_count - 1);
            $source->version++;
            $source->save();

            TicketActivity::record($source, 'split', $actor, ['into' => $new->ticket_no]);
            TicketActivity::record($new, 'split_from', $actor, ['from' => $source->ticket_no]);

            return $new;
        });
    }

    /** Kaynağın tüm iletilerini hedefe taşır; geçmişte taşınmış iletilerin asıl talebi korunur. */
    private function moveMessages(Ticket $source, Ticket $target): int
    {
        $query = DB::table('support_messages')->where('ticket_id', $source->getKey());
        $count = (clone $query)->count();

        (clone $query)->whereNull('original_ticket_id')->update(['ticket_id' => $target->getKey(), 'original_ticket_id' => $source->getKey()]);
        (clone $query)->update(['ticket_id' => $target->getKey()]);

        return $count;
    }

    /** İzleyiciler ve etiketler hedefe geçer (çakışanlar atlanır). */
    private function mergeCollections(Ticket $source, Ticket $target): void
    {
        foreach ($source->followers()->get() as $follower) {
            $target->followers()->firstOrCreate(
                $follower->user_id !== null ? ['user_id' => $follower->user_id] : ['email' => $follower->email],
                ['name' => $follower->name],
            );
        }

        $target->tags()->syncWithoutDetaching($source->tags()->pluck('support_tags.id')->all());
    }

    /** Hedefin SLA vadelerinde en erken olan kazanır; kaynağın SLA'sı temizlenir. */
    private function mergeSla(Ticket $source, Ticket $target): void
    {
        // Hedef ilk yanıtını zaten vermişse vadesi geriye dönük öne çekilmez (SLA istatistiği bozulurdu).
        if ($target->first_responded_at === null) {
            $target->first_response_due_at = $this->earliest($target->first_response_due_at, $source->first_responded_at === null ? $source->first_response_due_at : null);
        }
        $target->resolution_due_at = $this->earliest($target->resolution_due_at, $source->resolution_due_at);

        foreach (['first_response_due_at', 'resolution_due_at', 'sla_paused_at'] as $column) {
            $source->{$column} = null;
        }
    }

    private function message(Ticket $ticket, string $body): void
    {
        (new SupportMessage)->forceFill([
            'ticket_id' => $ticket->getKey(),
            'kind' => MessageKind::System,
            'direction' => MessageDirection::Internal,
            'author_type' => MessageAuthorType::System,
            'author_name' => __('support.system_author'),
            'channel' => $ticket->channel,
            'body_text' => $body,
        ])->save();
    }

    private function earliest(?Carbon $a, ?Carbon $b): ?Carbon
    {
        return match (true) {
            $a === null => $b,
            $b === null => $a,
            default => $a <= $b ? $a : $b,
        };
    }

    private function latest(?Carbon $a, ?Carbon $b): ?Carbon
    {
        return match (true) {
            $a === null => $b,
            $b === null => $a,
            default => $a >= $b ? $a : $b,
        };
    }
}
