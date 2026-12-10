<?php

namespace App\Console\Commands;

use App\Services\BackupManager;
use Illuminate\Console\Command;

class BackupDis extends Command
{
    protected $signature = 'dis:backup {--redaction-source=}';

    protected $description = 'Create an encrypted database and storage backup';

    public function handle(BackupManager $manager): int
    {
        try {
            $receipt = $manager->backup($this->option('redaction-source') ?: null);
            $this->info('DIS backup succeeded: '.$receipt['bundle']);

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('DIS backup failed; latest receipt is marked failure.');

            return self::FAILURE;
        }
    }
}
