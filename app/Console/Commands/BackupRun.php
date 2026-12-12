<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupRunner;
use Illuminate\Console\Command;

class BackupRun extends Command
{
    protected $signature = 'shop:backup';

    protected $description = 'Make an encrypted backup, verify it, copy it off-laptop and prune old ones.';

    public function handle(BackupRunner $runner): int
    {
        $r = $runner->run();

        if ($r['status'] !== 'ok') {
            $this->error('Backup FAILED: '.$r['error']);

            return self::FAILURE;
        }

        $this->info('Backup OK: '.$r['path']);
        if ($r['error']) {
            $this->warn($r['error']);
        }

        return self::SUCCESS;
    }
}
