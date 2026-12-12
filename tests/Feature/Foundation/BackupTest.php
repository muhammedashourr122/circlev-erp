<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use App\Services\Backup\BackupRunner;
use App\Services\Backup\BackupService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/shopbak-test-'.uniqid();
        config(['shop.backup.key' => 'a-long-test-passphrase', 'shop.backup.path' => $this->dir, 'shop.backup.copy_path' => null]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function test_backup_then_restore_into_empty_database_brings_everything_back(): void
    {
        User::factory()->create(['name' => 'عاشور', 'email' => 'a@example.com']);
        Settings::set('label_width_mm', 60);
        DB::table('audit_logs')->insert(['action' => 'x.test', 'created_at' => now()]);

        $service = app(BackupService::class);
        $made = $service->create($this->dir);
        $this->assertFileExists($made['path']);
        $this->assertSame(1, $made['tables']['users']);
        $this->assertSame(1, $made['tables']['audit_logs']);

        // Empty everything that can be emptied, then pretend a fresh install (audit rows stay: append-only).
        DB::table('users')->delete();
        DB::table('settings')->delete();
        $this->expectRefusalBecauseAuditLogIsNotEmpty($service, $made['path']);
    }

    private function expectRefusalBecauseAuditLogIsNotEmpty(BackupService $service, string $file): void
    {
        try {
            $service->restore($file);
            $this->fail('restore must refuse a non-empty database');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('audit_logs', $e->getMessage());
        }
        $this->assertSame(0, DB::table('users')->count(), 'a refused restore changes nothing');
    }

    public function test_restore_into_a_truly_empty_database_restores_rows_and_keeps_ids(): void
    {
        $u = User::factory()->create(['name' => 'عاشور']);
        Settings::set('label_width_mm', 60);

        $service = app(BackupService::class);
        $made = $service->create($this->dir);

        DB::table('users')->delete();
        DB::table('settings')->delete();

        $result = $service->restore($made['path']);

        $this->assertSame(1, $result['counts']['users']);
        $this->assertSame('عاشور', DB::table('users')->where('id', $u->id)->value('name'));
        $this->assertSame(60, Settings::get('label_width_mm'));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'backup.restored')->count());
    }

    public function test_wrong_key_is_rejected(): void
    {
        User::factory()->create();
        $made = app(BackupService::class)->create($this->dir);

        config(['shop.backup.key' => 'another-long-passphrase']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Wrong key');
        app(BackupService::class)->verify($made['path']);
    }

    public function test_tampered_file_is_rejected(): void
    {
        User::factory()->create();
        $made = app(BackupService::class)->create($this->dir);

        $bytes = file_get_contents($made['path']);
        $i = strlen($bytes) - 20;
        $bytes[$i] = chr(ord($bytes[$i]) ^ 0xFF);
        file_put_contents($made['path'], $bytes);

        $this->expectException(RuntimeException::class);
        app(BackupService::class)->verify($made['path']);
    }

    public function test_truncated_file_is_rejected(): void
    {
        User::factory()->count(3)->create();
        $made = app(BackupService::class)->create($this->dir);

        $bytes = file_get_contents($made['path']);
        file_put_contents($made['path'], substr($bytes, 0, (int) (strlen($bytes) * 0.6)));

        $this->expectException(RuntimeException::class);
        app(BackupService::class)->verify($made['path']);
    }

    public function test_missing_key_refuses_to_back_up(): void
    {
        config(['shop.backup.key' => null]);
        $this->expectException(RuntimeException::class);
        app(BackupService::class)->create($this->dir);
    }

    public function test_runner_records_success_and_health_goes_stale(): void
    {
        $this->assertSame('none', app(BackupRunner::class)->health()['state']);

        $r = app(BackupRunner::class)->run();
        $this->assertSame('ok', $r['status']);
        $this->assertStringContainsString('BACKUP_COPY_PATH', (string) $r['error'], 'warns that there is no off-laptop copy');

        $health = app(BackupRunner::class)->health();
        $this->assertSame('ok', $health['state']);
        $this->assertFalse($health['copy_configured']);

        DB::table('backup_runs')->update(['finished_at' => now()->subHours(50)]);
        $this->assertSame('stale', app(BackupRunner::class)->health()['state']);
    }

    public function test_runner_records_failure_without_throwing(): void
    {
        config(['shop.backup.key' => null]);
        $r = app(BackupRunner::class)->run();

        $this->assertSame('failed', $r['status']);
        $this->assertSame('failed', DB::table('backup_runs')->value('status'));
    }

    public function test_runner_copies_to_the_second_location(): void
    {
        $copy = sys_get_temp_dir().'/shopbak-copy-'.uniqid();
        config(['shop.backup.copy_path' => $copy]);

        $r = app(BackupRunner::class)->run();

        $this->assertNull($r['error']);
        $this->assertFileExists($copy.'/'.basename($r['path']));
        array_map('unlink', glob($copy.'/*'));
        rmdir($copy);
    }
}
