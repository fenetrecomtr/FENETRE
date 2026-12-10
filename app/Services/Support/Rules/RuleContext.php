<?php

namespace App\Services\Support\Rules;

use App\Enums\Support\RuleField;
use App\Models\Support\Ticket;
use Illuminate\Support\Str;

/** Kural koşullarının değerlendirildiği, talepten türetilmiş salt-okunur alan değerleri. */
final readonly class RuleContext
{
    /** @param array<string, string|int|null> $values `RuleField` değeri => normalize değer */
    private function __construct(private array $values) {}

    /**
     * @param  string  $body  İlk/son müşteri iletisinin düz metni.
     * @param  bool  $withinBusinessHours  Talep şimdi iş saati içinde mi geldi?
     */
    public static function forTicket(Ticket $ticket, string $body, bool $withinBusinessHours, ?int $planId = null, ?string $licenseStatus = null): self
    {
        $email = mb_strtolower($ticket->requester_email);

        return new self([
            RuleField::Subject->value => mb_strtolower($ticket->subject),
            RuleField::Body->value => mb_strtolower($body),
            RuleField::RequesterEmail->value => $email,
            RuleField::RequesterDomain->value => str_contains($email, '@') ? Str::afterLast($email, '@') : '',
            RuleField::Channel->value => $ticket->channel->value,
            RuleField::Priority->value => $ticket->priority->value,
            RuleField::Type->value => $ticket->type->value,
            RuleField::CategoryId->value => $ticket->category_id,
            RuleField::QueueId->value => $ticket->queue_id,
            RuleField::CustomerId->value => $ticket->customer_id,
            RuleField::HasCustomer->value => $ticket->customer_id !== null ? 'true' : 'false',
            RuleField::PlanId->value => $planId,
            RuleField::LicenseStatus->value => $licenseStatus,
            RuleField::HourOfDay->value => $withinBusinessHours ? 'business' : 'after_hours',
            RuleField::Language->value => $ticket->requester_locale,
        ]);
    }

    public function value(RuleField $field): string|int|null
    {
        return $this->values[$field->value] ?? null;
    }
}
