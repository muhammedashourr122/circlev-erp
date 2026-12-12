<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_shop_screen_needs_login(): void
    {
        foreach (['/shop/settings', '/backups', '/audit'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/backups/run')->assertRedirect('/login');
        $this->put('/shop/settings', [])->assertRedirect('/login');
    }

    public function test_label_size_can_be_changed_and_is_audited(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/shop/settings', ['shop_name' => 'محلي', 'label_width_mm' => 100, 'label_height_mm' => 150])->assertRedirect();

        $this->assertSame(100, Settings::get('label_width_mm'));
        $this->assertSame(150, Settings::get('label_height_mm'));
        $audit = DB::table('audit_logs')->where('action', 'settings.updated')->first();
        $this->assertNotNull($audit);
        $this->assertSame(50, json_decode($audit->before, true)['label_width_mm']);
    }

    public function test_label_size_outside_the_printer_limits_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/shop/settings', ['shop_name' => 'x', 'label_width_mm' => 150, 'label_height_mm' => 30])->assertSessionHasErrors('label_width_mm');
        $this->put('/shop/settings', ['shop_name' => 'x', 'label_width_mm' => 50, 'label_height_mm' => 0])->assertSessionHasErrors('label_height_mm');
        $this->assertSame(50, Settings::get('label_width_mm'));
    }

    public function test_backup_now_button_works_and_screens_render(): void
    {
        config(['shop.backup.key' => 'a-long-test-passphrase', 'shop.backup.path' => sys_get_temp_dir().'/shopbak-ui-'.uniqid(), 'shop.backup.copy_path' => null]);
        $this->actingAs(User::factory()->create());

        $this->post('/backups/run')->assertRedirect()->assertSessionHas('status');
        $this->get('/backups')->assertOk();
        $this->get('/audit')->assertOk();
        $this->get('/audit?action=backup')->assertOk();
        $this->get('/shop/settings')->assertOk();
        $this->get('/dashboard')->assertOk();

        array_map('unlink', glob(config('shop.backup.path').'/*'));
        rmdir(config('shop.backup.path'));
    }

    public function test_login_and_failed_login_are_audited(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors();
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'auth.failed')->count());

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'auth.login')->count());
    }
}
