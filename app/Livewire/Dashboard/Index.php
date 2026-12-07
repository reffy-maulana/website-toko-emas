<?php

namespace App\Livewire\Dashboard;

use App\Services\DashboardService;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('access-dashboard');
    }

    public function render(DashboardService $dashboardService): View
    {
        $this->authorize('access-dashboard');

        return view('livewire.dashboard.index', $dashboardService->summary(auth()->user()));
    }
}
