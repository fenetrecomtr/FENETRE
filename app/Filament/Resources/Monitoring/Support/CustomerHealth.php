<?php

namespace App\Filament\Resources\Monitoring\Support;

use App\Enums\Monitoring\HealthState;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Infolists\Components\ViewEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Müşteri listesi için "Sağlık" sütunu: müşterinin kurulumları arasındaki EN KÖTÜ durum. Değer tek bir alt sorguyla
 * (N+1 yok) listeye eklenir. Müşteri listesine bağlamak için `scope()` sorguya, `column()` tabloya eklenir.
 */
final class CustomerHealth
{
    /** Alt sorgunun sütun takma adı. */
    public const ALIAS = 'worst_installation_state';

    /**
     * Müşteri sorgusuna en kötü kurulum durumunu ekler.
     *
     * @param  Builder<Customer>  $customers
     * @return Builder<Customer>
     */
    public static function scope(Builder $customers): Builder
    {
        $monitor = new InstallationMonitor;

        $worst = InstallationMonitor::query()
            ->select($monitor->qualifyColumn('state'))
            ->whereIn('installation_id', Installation::query()->select('id')->whereColumn('customer_id', $customers->qualifyColumn('id')))
            ->orderByRaw(StatePresentation::severityOrder($customers->getQuery()->getGrammar(), $monitor->qualifyColumn('state')))
            ->limit(1);

        return $customers->addSelect([self::ALIAS => $worst]);
    }

    /** Sütun tanımı: durum rozeti (renk + ikon + metin), kötülük sırasına göre sıralanabilir. */
    public static function column(): TextColumn
    {
        return TextColumn::make(self::ALIAS)
            ->label(__('monitoring_panel.customer.health'))
            ->badge()
            ->state(fn (Customer $record): ?HealthState => HealthState::tryFrom((string) $record->getAttribute(self::ALIAS)))
            ->placeholder(__('monitoring_panel.customer.not_monitored'))
            ->tooltip(__('monitoring_panel.customer.health_help'))
            // Azalan sıra "en kötü önce"dir; kurulumu olmayan müşteriler her iki yönde de sonda kalır.
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                ->orderByRaw($query->getQuery()->getGrammar()->wrap(self::ALIAS).' IS NULL')
                ->orderByRaw(StatePresentation::severityOrder($query->getQuery()->getGrammar(), self::ALIAS).' '.($direction === 'desc' ? 'ASC' : 'DESC')));
    }

    /** Müşteri bilgi listesi girdisi: her kurulum için durum rozeti (renk + ikon + metin) ve izleyiciye bağlantı. */
    public static function infolistEntry(): ViewEntry
    {
        return ViewEntry::make('installation_health')
            ->label(__('monitoring_panel.customer.installations_health'))
            ->view('filament.monitoring.customer-installation-badges')
            ->viewData(fn (Customer $record): array => ['installations' => self::installationBadges($record)])
            ->visible(fn (): bool => Gate::allows('viewAny', InstallationMonitor::class));
    }

    /**
     * Görünüme hazır kurulum rozetleri: etiket, izleme kaydı ve (izleyiciyi görme yetkisi varsa) izleyici bağlantısı.
     * Sorgu ve yetki kontrolü görünümde değil burada yapılır.
     *
     * @return list<array{label: string, monitor: ?InstallationMonitor, watchUrl: ?string}>
     */
    private static function installationBadges(Customer $customer): array
    {
        return array_values($customer->installations()->with('monitor')->orderBy('label')->get()
            ->map(function (Installation $installation): array {
                $monitor = $installation->monitor;

                return [
                    'label' => (string) $installation->label,
                    'monitor' => $monitor,
                    'watchUrl' => $monitor !== null && Gate::allows('view', $monitor)
                        ? MonitorResource::getUrl('view', ['record' => $monitor])
                        : null,
                ];
            })
            ->all());
    }
}
