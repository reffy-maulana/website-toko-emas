<?php

namespace App\Livewire\Settings;

use App\Enums\Ability;
use App\Models\AuditLog;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Backup database')]
class DatabaseBackup extends Component
{
    public function mount(): void
    {
        $this->authorize(Ability::ManageDatabaseBackups->value);
    }

    public function render(): View
    {
        $this->authorize(Ability::ManageDatabaseBackups->value);

        $recentBackups = AuditLog::query()
            ->with('user:id,name')
            ->where('action', 'database.backup_downloaded')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('livewire.settings.database-backup', [
            'recentBackups' => $recentBackups,
            'lastBackup' => $recentBackups->first(),
        ]);
    }
}
