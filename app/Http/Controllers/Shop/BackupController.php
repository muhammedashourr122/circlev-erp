<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\Backup\BackupRunner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BackupController extends Controller
{
    public function index(BackupRunner $runner): Response
    {
        return Inertia::render('shop/backups', [
            'health' => $runner->health(),
            'runs' => DB::table('backup_runs')->orderByDesc('id')->limit(30)
                ->get(['id', 'kind', 'status', 'path', 'size_bytes', 'error', 'finished_at'])
                ->map(fn ($r) => [
                    'id' => $r->id, 'status' => $r->status, 'file' => $r->path ? basename($r->path) : null,
                    'size_bytes' => $r->size_bytes, 'error' => $r->error, 'finished_at' => $r->finished_at,
                ]),
        ]);
    }

    public function run(BackupRunner $runner): RedirectResponse
    {
        $r = $runner->run();

        return back()->with($r['status'] === 'ok' ? 'status' : 'error', $r['status'] === 'ok' ? 'النسخة الاحتياطية اتعملت' : 'النسخة فشلت: '.$r['error']);
    }
}
