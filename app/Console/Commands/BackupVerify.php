<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;

class BackupVerify extends Command
{
    protected $signature = 'shop:backup-verify {file? : defaults to the newest backup}';

    protected $description = 'Decrypt and check a backup without touching the database.';

    public function handle(BackupService $service): int
    {
        $file = $this->argument('file');
        if (! $file) {
            $files = glob(rtrim(config('shop.backup.path'), '/\\').DIRECTORY_SEPARATOR.'shop-*.shopbak') ?: [];
            rsort($files);
            $file = $files[0] ?? null;
        }
        if (! $file) {
            $this->error('No backup found.');

            return self::FAILURE;
        }

        try {
            $r = $service->verify($file);
        } catch (\Throwable $e) {
            $this->error('NOT OK: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("OK: $file");
        foreach ($r['counts'] as $t => $n) {
            $this->line(sprintf('  %-20s %d rows', $t, $n));
        }

        return self::SUCCESS;
    }
}
