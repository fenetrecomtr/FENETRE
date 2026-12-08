<?php

namespace App\Filament\Resources\Monitoring\Monitors\Pages;

use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

/** İzleyici yapılandırmasını düzenler; durum önbelleği alanları formda yoktur ve kaydedilemez. */
class EditMonitor extends EditRecord
{
    protected static string $resource = MonitorResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var InstallationMonitor $monitor */
        $monitor = $this->getRecord();

        return $monitor->installation->label;
    }

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }
}
