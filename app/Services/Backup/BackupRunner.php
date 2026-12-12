<?php

namespace App\Services\Backup;

use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Runs a backup, verifies it, copies it off-laptop, prunes old files and records the outcome. */
class BackupRunner
{
    public function __construct(private BackupService $service) {}

    /** @return array{status:string,path:?string,error:?string} */
    public function run(): array
    {
        $started = now();
        $path = null;
        $warning = null;

        try {
            $made = $this->service->create(config('shop.backup.path'));
            $path = $made['path'];

            // Prove the file can be read back with the key before calling it a good backup.
            $this->service->verify($path);

            if ($copy = config('shop.backup.copy_path')) {
                try {
                    if (! is_dir($copy) && ! @mkdir($copy, 0770, true) && ! is_dir($copy)) {
                        throw new \RuntimeException("cannot create $copy");
                    }
                    if (! @copy($path, rtrim($copy, '/\\').DIRECTORY_SEPARATOR.basename($path))) {
                        throw new \RuntimeException("cannot copy to $copy");
                    }
                } catch (Throwable $e) {
                    $warning = 'النسخة اتعملت بس مفيش نسخة تانية برا اللاب: '.$e->getMessage();
                }
            } else {
                $warning = 'مفيش مكان نسخة تانية برا اللاب (BACKUP_COPY_PATH).';
            }

            $this->prune(config('shop.backup.path'));
            if ($copy ?? null) {
                $this->prune($copy);
            }

            DB::table('backup_runs')->insert([
                'kind' => 'backup', 'status' => 'ok', 'path' => $path, 'size_bytes' => $made['size'],
                'sha256' => $made['sha256'], 'tables' => json_encode($made['tables']),
                'error' => $warning, 'started_at' => $started, 'finished_at' => now(),
            ]);
            Audit::record('backup.created', ['type' => 'Backup', 'id' => basename($path)], null, null, ['size' => $made['size']]);

            return ['status' => 'ok', 'path' => $path, 'error' => $warning];
        } catch (Throwable $e) {
            DB::table('backup_runs')->insert([
                'kind' => 'backup', 'status' => 'failed', 'path' => $path, 'error' => $e->getMessage(),
                'started_at' => $started, 'finished_at' => now(),
            ]);
            Audit::record('backup.failed', null, null, null, ['error' => $e->getMessage()]);

            return ['status' => 'failed', 'path' => $path, 'error' => $e->getMessage()];
        }
    }

    /** @return array{state:string,last_ok_at:?string,hours_ago:?int,copy_configured:bool,last_error:?string} */
    public function health(): array
    {
        $last = DB::table('backup_runs')->where('kind', 'backup')->where('status', 'ok')->orderByDesc('finished_at')->first();
        $lastRun = DB::table('backup_runs')->where('kind', 'backup')->orderByDesc('id')->first();
        $hours = $last ? (int) Carbon::parse($last->finished_at)->diffInHours(now(), true) : null;

        $state = match (true) {
            $last === null => 'none',
            $hours > config('shop.backup.warn_after_hours') => 'stale',
            default => 'ok',
        };

        return [
            'state' => $state,
            'last_ok_at' => $last?->finished_at,
            'hours_ago' => $hours,
            'copy_configured' => (bool) config('shop.backup.copy_path'),
            'last_error' => $lastRun && $lastRun->status === 'failed' ? $lastRun->error : null,
        ];
    }

    private function prune(string $dir): void
    {
        $limit = now()->subDays(config('shop.backup.keep_days'))->getTimestamp();
        foreach (glob(rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'shop-*.shopbak') ?: [] as $file) {
            if (filemtime($file) < $limit) {
                @unlink($file);
            }
        }
    }
}
