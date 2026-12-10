<?php

namespace App\Console\Commands;

use App\Services\RedactionLedger;
use Illuminate\Console\Command;

class ExportRedactionLedger extends Command
{
    protected $signature = 'dis:redactions:export {path} {--connection=}';

    protected $description = 'Export the redaction ledger to a separate operational source';

    public function handle(RedactionLedger $ledger): int
    {
        $payload = $ledger->export($this->argument('path'), $this->option('connection') ?: null);
        $this->info('Redaction ledger exported: '.count($payload['records']).' records.');

        return self::SUCCESS;
    }
}
