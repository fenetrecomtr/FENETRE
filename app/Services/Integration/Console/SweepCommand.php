<?php

namespace App\Services\Integration\Console;

use App\Services\Integration\Sweeps\SweepGroup;
use App\Services\Integration\Sweeps\SweepRunner;
use Illuminate\Console\Command;

/** `integration:sweep`: tarih/eşik tabanlı bildirim tetikleyicilerini (süre dolması, vade, oran aşımı) çalıştırır. */
final class SweepCommand extends Command
{
    protected $signature = 'integration:sweep {--group= : frequent, hourly veya daily (boşsa tümü)}';

    protected $description = 'Süre, vade ve eşik tabanlı bildirim tetikleyicilerini tarar';

    public function handle(SweepRunner $runner): int
    {
        $group = $this->option('group') === null ? null : SweepGroup::tryFrom((string) $this->option('group'));

        if ($this->option('group') !== null && $group === null) {
            $this->components->error(__('integration.command.invalid_group'));

            return self::INVALID;
        }

        $failed = false;

        foreach ($runner->run($group) as $name => $sent) {
            $failed = $failed || $sent === null;
            $this->line($sent === null ? __('integration.command.failed', ['sweep' => $name]) : __('integration.command.done', ['sweep' => $name, 'count' => $sent]));
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
