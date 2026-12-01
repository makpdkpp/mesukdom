<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Tests\TestCase;

final class AdminWebMigrationSafetyTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-migrate-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.migrate_token' => self::TOKEN]);
    }

    public function test_support_admin_cannot_run_migrate_or_rollback_even_with_valid_token(): void
    {
        $support = User::factory()->create(['role' => 'support_admin']);

        Artisan::shouldReceive('call')->never();

        $this->actingAs($support)->post('/admin/maintenance/migrate', ['migrate_token' => self::TOKEN])->assertForbidden();
        $this->actingAs($support)->post('/admin/maintenance/rollback', ['migrate_token' => self::TOKEN])->assertForbidden();
    }

    public function test_support_admin_cannot_open_migration_page(): void
    {
        $support = User::factory()->create(['role' => 'support_admin']);

        $this->actingAs($support)->get('/admin/dbmigration')->assertForbidden();
    }

    public function test_actions_are_forbidden_in_production_even_for_super_admin_with_token(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->app['env'] = 'production';
        // CSRF is only auto-skipped in the testing env; skip it so the 403 comes from the controller.
        $this->withoutMiddleware(PreventRequestForgery::class);

        Artisan::shouldReceive('call')->never();

        $this->actingAs($admin)->post('/admin/maintenance/migrate', ['migrate_token' => self::TOKEN])->assertForbidden();
        $this->actingAs($admin)->post('/admin/maintenance/rollback', ['migrate_token' => self::TOKEN])->assertForbidden();
    }

    public function test_actions_require_token_for_super_admin_outside_production(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        Artisan::shouldReceive('call')->never();

        $this->actingAs($admin)->post('/admin/maintenance/migrate', ['migrate_token' => 'wrong'])->assertForbidden();
        $this->actingAs($admin)->post('/admin/maintenance/rollback')->assertForbidden();

        config(['app.migrate_token' => '']);
        $this->actingAs($admin)->post('/admin/maintenance/migrate', ['migrate_token' => ''])->assertForbidden();
    }

    public function test_failure_does_not_expose_exception_message_or_trace(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        Artisan::shouldReceive('call')->once()->andThrow(new RuntimeException('SECRET-DB-DETAIL'));

        $response = $this->actingAs($admin)->post('/admin/maintenance/migrate', ['migrate_token' => self::TOKEN]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionMissing('migrateOutput');
        $this->assertStringNotContainsString('SECRET-DB-DETAIL', (string) session('error'));
    }

    public function test_page_hides_action_buttons_in_production_and_shows_them_in_dev(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get('/admin/dbmigration')
            ->assertOk()
            ->assertSee(route('admin.maintenance.migrate'), false);

        $this->app['env'] = 'production';

        $this->actingAs($admin)->get('/admin/dbmigration')
            ->assertOk()
            ->assertDontSee(route('admin.maintenance.migrate'), false)
            ->assertDontSee(route('admin.maintenance.rollback'), false);
    }
}
