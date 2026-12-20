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

    public function test_owner_can_open_backup_page_download_backup_and_activity_is_recorded(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $path = tempnam(sys_get_temp_dir(), 'gold-backup-');
        file_put_contents($path, '-- SQL backup');
        $this->mock(DatabaseBackupService::class)->shouldReceive('create')->once()->andReturn($path);

        $this->actingAs($owner)
            ->get(route('backups.index'))
            ->assertOk()
            ->assertSee('Backup database');

        try {
            $response = $this->actingAs($owner)->post(route('backups.download'));
            $response->assertOk()->assertDownload();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertDatabaseHas('audit_logs', ['user_id' => $owner->id, 'action' => 'database.backup_downloaded']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_staff_and_guests_cannot_access_backup_page_or_create_backup(): void
    {
        $this->mock(DatabaseBackupService::class)->shouldNotReceive('create');
        $this->get(route('backups.index'))->assertRedirect(route('login'));
        $this->post(route('backups.download'))->assertRedirect(route('login'));

        foreach ([UserRole::Admin, UserRole::Cashier] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('backups.index'))->assertForbidden();
            $this->actingAs($user)->post(route('backups.download'))->assertForbidden();
        }
    }

    public function test_failure_returns_a_safe_error_without_exposing_details(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $this->mock(DatabaseBackupService::class)->shouldReceive('create')->once()->andThrow(new RuntimeException('private connection detail'));

        $response = $this->actingAs($owner)->from(route('backups.index'))->post(route('backups.download'));
        $response->assertRedirect(route('backups.index'))->assertSessionHasErrors('backup');
        $this->assertStringNotContainsString('private connection detail', session('errors')->first('backup'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'database.backup_downloaded']);
    }
}
