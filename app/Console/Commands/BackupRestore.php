<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;

class BackupRestore extends Command
{
    protected $signature = 'shop:restore {file} {--force : do not ask for confirmation}';

    protected $description = 'Restore a backup into an EMPTY, migrated database (e.g. a new machine).';

    public function handle(BackupService $service): int
    {
        if (! $this->option('force') && ! $this->confirm('Restore into this database? It must be empty.')) {
            return self::FAILURE;
        }

        try {
            $r = $service->restore($this->argument('file'));
        } catch (\Throwable $e) {
            $this->error('Restore FAILED (nothing was changed): '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Restored.');
        foreach ($r['counts'] as $t => $n) {
            $this->line(sprintf('  %-20s %d rows', $t, $n));
        }

        return self::SUCCESS;
    }
}
