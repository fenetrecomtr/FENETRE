<?php

namespace App\Filament\Resources\Support\Tickets;

use App\Enums\Support\SlaBreachState;
use App\Models\Support\Ticket;
use Illuminate\Support\Carbon;

/**
 * Talebin SLA durumunu liste ve kayıt ekranlarında gösterilecek kısa metne çevirir (salt sunum; vadeleri hesaplamaz).
 *
 * Gösterilen sayaç, henüz karşılanmamış en yakın hedeftir: önce ilk yanıt, o verildikten sonra çözüm.
 */
final class SlaPresenter
{
    /**
     * @return array{label: string, color: string, due: Carbon|null, target: string|null}|null Kapalı talepte null.
     */
    public static function summary(Ticket $ticket): ?array
    {
        if (! $ticket->status->isOpenState()) {
            return null;
        }

        [$target, $due] = self::nextTarget($ticket);

        if ($ticket->breachState() === SlaBreachState::Paused) {
            return ['label' => __('support_panel.sla.paused'), 'color' => 'gray', 'due' => $due, 'target' => $target];
        }

        if ($due === null) {
            return null;
        }

        $seconds = (int) now()->diffInSeconds($due, false);

        return [
            'label' => ($seconds < 0 ? '−' : '').self::duration(abs($seconds)),
            'color' => match (true) {
                $seconds < 0 || $ticket->breachState() === SlaBreachState::Breached => 'danger',
                $ticket->breachState() === SlaBreachState::Warning => 'warning',
                default => 'success',
            },
            'due' => $due,
            'target' => $target,
        ];
    }

    /** Saniyeyi dile uygun kısa süre metnine çevirir (örn. `2sa 14dk`); bir dakikanın altı `<1dk` olur. */
    public static function duration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);

        if ($minutes < 1) {
            return '<1'.__('support_panel.duration.minute');
        }

        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $rest = $minutes % 60;

        return match (true) {
            $days > 0 => $days.__('support_panel.duration.day').' '.$hours.__('support_panel.duration.hour'),
            $hours > 0 => $hours.__('support_panel.duration.hour').' '.$rest.__('support_panel.duration.minute'),
            default => $rest.__('support_panel.duration.minute'),
        };
    }

    /** @return array{0: string|null, 1: Carbon|null} Hedef türü (`first_response`|`resolution`) ve vadesi. */
    private static function nextTarget(Ticket $ticket): array
    {
        if ($ticket->first_responded_at === null && $ticket->first_response_due_at !== null) {
            return ['first_response', $ticket->first_response_due_at];
        }

        return $ticket->resolution_due_at !== null ? ['resolution', $ticket->resolution_due_at] : [null, null];
    }
}
