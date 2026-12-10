<?php

namespace App\Console\Commands;

use App\Services\BackupManager;
use Illuminate\Console\Command;

class RestoreDis extends Command
{
    protected $signature = 'dis:restore {bundle} {--target-root=} {--redaction-source=}';

    protected $description = 'Restore an encrypted backup into a separate, redaction-verified environment';

    public function handle(BackupManager $manager): int
    {
        $targetRoot = (string) $this->option('target-root');
        $redactionSource = (string) ($this->option('redaction-source') ?: config('backup.redaction_source'));
        if ($targetRoot === '' || $redactionSource === '') {
            $this->error('Restore requires --target-root and --redaction-source.');

            return self::FAILURE;
        }

        try {
            $manager->restore((string) $this->argument('bundle'), $targetRoot, $redactionSource);
            $this->info('DIS restore verified; target status is ready.');

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('DIS restore blocked; inspect restore-status.json in the target.');

            return self::FAILURE;
        }
    }
}
