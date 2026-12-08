<?php

namespace App\Services\Support\Rules;

use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Enums\Support\TicketType;

/** Kural motorunun sonucu: uygulanacak değişiklikler. Uygulama `TicketService`'e aittir. */
final class RuleOutcome
{
    public ?int $queueId = null;

    public ?TicketPriority $priority = null;

    public ?int $categoryId = null;

    public ?TicketType $type = null;

    /** @var list<string> */
    public array $tags = [];

    public ?int $assignUserId = null;

    public bool $assignViaQueue = false;

    /** @var list<int> */
    public array $followerUserIds = [];

    public ?TicketStatus $status = null;

    public bool $markSpam = false;

    /** null: kurallar karışmadı; false: otomatik yanıt bastırıldı. */
    public ?bool $sendAcknowledgement = null;

    /** @var list<string> */
    public array $notes = [];

    /** @var list<int> Eşleşen kural kimlikleri (günlük için). */
    public array $matchedRuleIds = [];

    public function matched(): bool
    {
        return $this->matchedRuleIds !== [];
    }
}
