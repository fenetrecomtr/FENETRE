<?php

namespace App\Filament\Resources\Support\Tickets\Pages;

use App\Filament\Resources\Support\Tickets\Actions\CreateTicketAction;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Filament\Resources\Support\Tickets\TicketTabs;
use App\Filament\Support\PanelUser;
use App\Models\Support\Ticket;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** Talep kuyruğu: görünüm sekmeleri (Benim, Atanmamış, SLA Riski, Bekleyen ...) ve yeni talep eylemi. */
class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateTicketAction::make()];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $user = PanelUser::find();
        $tabs = [];

        foreach (TicketTabs::KEYS as $key) {
            $tab = Tab::make(__("support_panel.tabs.{$key}"))->modifyQueryUsing(fn (Builder $query): Builder => TicketTabs::apply($key, $query, $user));

            if ($key === 'trash' && ! $user->can('restoreAny', Ticket::class)) {
                continue;
            }

            if (in_array($key, TicketTabs::BADGED, true)) {
                $count = TicketTabs::count($key, $user);
                $tab->badge($count > 0 ? $count : null)->badgeColor($key === 'sla_risk' ? 'danger' : 'primary');
            }

            $tabs[$key] = $tab;
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'open';
    }
}
