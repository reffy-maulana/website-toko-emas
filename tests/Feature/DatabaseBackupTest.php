<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_download_backup_and_activity_is_recorded(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $path = tempnam(sys_get_temp_dir(), 'gold-backup-');
        file_put_contents($path, '-- SQL backup');
        $this->mock(DatabaseBackupService::class)->shouldReceive('create')->once()->andReturn($path);

        try {
            $response = $this->actingAs($owner)->post(route('store-settings.backup'));
            $response->assertOk()->assertDownload();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertDatabaseHas('audit_logs', ['user_id' => $owner->id, 'action' => 'database.backup_downloaded']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_staff_and_guests_cannot_create_backup(): void
    {
        $this->mock(DatabaseBackupService::class)->shouldNotReceive('create');
        $this->post(route('store-settings.backup'))->assertRedirect(route('login'));
        foreach ([UserRole::Admin, UserRole::Cashier] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->post(route('store-settings.backup'))->assertForbidden();
        }
    }

    public function test_failure_returns_a_safe_error_without_exposing_details(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $this->mock(DatabaseBackupService::class)->shouldReceive('create')->once()->andThrow(new RuntimeException('private connection detail'));

        $response = $this->actingAs($owner)->from(route('store-settings.edit'))->post(route('store-settings.backup'));
        $response->assertRedirect(route('store-settings.edit'))->assertSessionHasErrors('backup');
        $this->assertStringNotContainsString('private connection detail', session('errors')->first('backup'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'database.backup_downloaded']);
    }
}
