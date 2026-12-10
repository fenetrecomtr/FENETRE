<?php

namespace App\Console\Commands;

use App\Support\DesignSystem\Tokens\DtcgExporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Output\OutputInterface;

/** Tasarım token'larını DTCG (`.tokens.json`) biçiminde dışa aktarır. */
class DesignTokensCommand extends Command
{
    protected $signature = 'design:tokens {--output= : Yazılacak .tokens.json dosyasının yolu; verilmezse standart çıktıya basılır}';

    protected $description = 'tokens.css içeriğini Design Tokens (DTCG 2025.10) JSON biçiminde dışa aktarır';

    public function handle(): int
    {
        $json = (new DtcgExporter)->json();
        $output = (string) $this->option('output');

        if ($output === '') {
            $this->output->write($json, false, OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        }

        if (! str_ends_with($output, '.tokens.json')) {
            $this->components->error(__('console.design.tokens_extension'));

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($output));
        File::put($output, $json);
        $this->components->info(__('console.design.tokens_written', ['path' => $output]));

        return self::SUCCESS;
    }
}
