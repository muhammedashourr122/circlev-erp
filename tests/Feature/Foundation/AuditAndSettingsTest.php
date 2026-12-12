<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_rows_cannot_be_updated_or_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        Audit::record('thing.done', ['type' => 'Thing', 'id' => 7], ['a' => 1], ['a' => 2], ['why' => 'test']);

        $row = DB::table('audit_logs')->first();
        $this->assertSame('thing.done', $row->action);
        $this->assertSame('7', $row->subject_id);

        $this->assertRefused(fn () => DB::table('audit_logs')->update(['action' => 'edited']));
        $this->assertRefused(fn () => DB::table('audit_logs')->delete());
        $this->assertSame(1, DB::table('audit_logs')->count());
    }

    private function assertRefused(callable $fn): void
    {
        // Run in a savepoint so the failed statement does not poison the test transaction.
        try {
            DB::transaction($fn);
            $this->fail('the database should refuse this');
        } catch (QueryException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }
    }

    public function test_settings_fall_back_to_defaults_and_can_be_changed(): void
    {
        $this->assertSame(50, Settings::get('label_width_mm'));
        $this->assertSame(30, Settings::get('label_height_mm'));

        Settings::set('label_width_mm', 100);
        Settings::set('label_height_mm', 150);

        $this->assertSame(100, Settings::get('label_width_mm'));
        $this->assertSame(150, Settings::all()['label_height_mm']);
    }
}
