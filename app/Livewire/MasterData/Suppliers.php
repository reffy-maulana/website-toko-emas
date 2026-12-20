<?php

namespace App\Livewire\MasterData;

use App\Models\Supplier;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Daftar Supplier')]
class Suppliers extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $phone = '';

    public string $address = '';

    public string $notes = '';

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

        $supplier = Supplier::query()->findOrFail($id);
        $this->editingId = $supplier->id;
        $this->name = $supplier->name;
        $this->phone = $supplier->phone ?? '';
        $this->address = $supplier->address ?? '';
        $this->notes = $supplier->notes ?? '';
        $this->isActive = $supplier->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('manage-master-data');
        $this->name = trim($this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'isActive' => ['required', 'boolean'],
        ]);

        $supplier = $this->editingId === null
            ? new Supplier
            : Supplier::query()->findOrFail($this->editingId);

        $supplier->fill([
            'name' => $validated['name'],
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'is_active' => $validated['isActive'],
        ]);
        $supplier->save();

        $this->showModal = false;
        $this->resetForm();
        Flux::toast(variant: 'success', text: 'Supplier berhasil disimpan.');
    }

    public function toggleStatus(int $id): void
    {
        $this->authorize('manage-master-data');

        $supplier = Supplier::query()->findOrFail($id);
        $supplier->is_active = ! $supplier->is_active;
        $supplier->save();

        Flux::toast(variant: 'success', text: $supplier->is_active ? 'Supplier diaktifkan.' : 'Supplier dinonaktifkan.');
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

        return view('livewire.master-data.suppliers', [
            'suppliers' => Supplier::query()
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->phone = '';
        $this->address = '';
        $this->notes = '';
        $this->isActive = true;
    }
}
