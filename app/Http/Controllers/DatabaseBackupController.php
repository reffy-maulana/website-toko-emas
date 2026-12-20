<?php

namespace App\Http\Controllers;

use App\Enums\Ability;
use App\Services\AuditLogService;
use App\Services\DatabaseBackupService;
use App\Services\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DatabaseBackupController extends Controller
{
    public function __invoke(Request $request, DatabaseBackupService $backup, AuditLogService $audit, StoreSettingsService $settings): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize(Ability::ManageDatabaseBackups->value);
        $path = null;

        try {
            $path = $backup->create();
            $audit->record($request->user(), 'database.backup_downloaded', $settings->current());

            return response()->download($path, 'backup-toko-emas-'.now()->format('Ymd-His').'.sql', [
                'Content-Type' => 'application/sql',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $exception) {
            if ($path !== null && is_file($path)) {
                @unlink($path);
            }

            return back()->withErrors(['backup' => 'Backup gagal dibuat. Pastikan mysqldump tersedia dan akun database memiliki izin yang diperlukan.']);
        }
    }
}
