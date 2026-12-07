<?php

namespace App\Livewire\MasterData;

use App\Models\GoldPurity;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Kadar emas')]
class Purities extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $karat = '';

    public ?string $purityPercentage = null;

    public string $description = '';

    public bool $isActive = true;

    public function mount(): void
    {
        $this->authorize('manage-master-data');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('manage-master-data');
        $this->resetForm();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('manage-master-data');

        $purity = GoldPurity::query()->findOrFail($id);
        $this->editingId = $purity->id;
        $this->name = $purity->name;
        $this->karat = (string) $purity->karat;
        $this->purityPercentage = $purity->purity_percentage === null ? null : (string) $purity->purity_percentage;
        $this->description = $purity->description ?? '';
        $this->isActive = $purity->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('manage-master-data');
        $this->name = trim($this->name);
        $this->purityPercentage = $this->purityPercentage === '' ? null : $this->purityPercentage;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('gold_purities', 'name')->ignore($this->editingId)],
            'karat' => ['required', 'numeric', 'decimal:0,2', 'between:1,24'],
            'purityPercentage' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'isActive' => ['required', 'boolean'],
        ]);

        $purity = $this->editingId === null
            ? new GoldPurity
            : GoldPurity::query()->findOrFail($this->editingId);

        $purity->fill([
            'name' => $validated['name'],
            'karat' => $validated['karat'],
            'purity_percentage' => $validated['purityPercentage'] ?? null,
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'is_active' => $validated['isActive'],
        ]);
        $purity->save();

        $this->showModal = false;
        $this->resetForm();
        Flux::toast(variant: 'success', text: 'Kadar emas berhasil disimpan.');
    }

    public function toggleStatus(int $id): void
    {
        $this->authorize('manage-master-data');

        $purity = GoldPurity::query()->findOrFail($id);
        $purity->is_active = ! $purity->is_active;
        $purity->save();

        Flux::toast(variant: 'success', text: $purity->is_active ? 'Kadar emas diaktifkan.' : 'Kadar emas dinonaktifkan.');
    }

    public function closeForm(): void
    {
        $this->authorize('manage-master-data');
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorize('manage-master-data');
        $search = trim($this->search);

        return view('livewire.master-data.purities', [
            'purities' => GoldPurity::query()
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%");
                })
                ->orderByDesc('karat')
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->karat = '';
        $this->purityPercentage = null;
        $this->description = '';
        $this->isActive = true;
    }
}
