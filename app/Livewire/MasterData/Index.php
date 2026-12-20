<?php

namespace App\Livewire\MasterData;

use App\Enums\Ability;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Master Data')]
class Index extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'categories';

    public function mount(): void
    {
        $this->authorizeAccess();

        if (! in_array($this->activeTab, ['categories', 'purities', 'gold-prices'], true)) {
            $this->activeTab = $this->defaultTab();
        }
    }

    public function switchTab(string $tab): void
    {
        $this->authorizeAccess();

        if (in_array($tab, ['categories', 'purities', 'gold-prices'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function render(): View
    {
        $this->authorizeAccess();

        return view('livewire.master-data.index', [
            'canManageMasterData' => auth()->user()->can(Ability::ManageMasterData->value),
            'canManageGoldPrices' => auth()->user()->can(Ability::ManageGoldPrices->value),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(
            auth()->user()?->can(Ability::ManageMasterData->value)
                || auth()->user()?->can(Ability::ManageGoldPrices->value),
            403,
        );
    }

    private function defaultTab(): string
    {
        if (auth()->user()->can(Ability::ManageMasterData->value)) {
            return 'categories';
        }

        return 'gold-prices';
    }
}
