<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Services\CustomerService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Pelanggan')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $phone = '';

    public string $address = '';

    public string $notes = '';

    public function mount(): void
    {
        $this->authorize('manage-customers');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('manage-customers');
        $this->resetForm();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('manage-customers');
        $customer = Customer::query()->findOrFail($id);

        $this->editingId = $customer->id;
        $this->name = $customer->name;
        $this->phone = $customer->phone ?? '';
        $this->address = $customer->address ?? '';
        $this->notes = $customer->notes ?? '';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(CustomerService $customerService): void
    {
        $this->authorize('manage-customers');
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $attributes = [
            'name' => trim($validated['name']),
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ];

        if ($this->editingId === null) {
            $customerService->create($attributes, auth()->user());
            Flux::toast(variant: 'success', text: 'Pelanggan berhasil ditambahkan.');
        } else {
            $customer = Customer::query()->findOrFail($this->editingId);
            $customerService->update($customer, $attributes, auth()->user());
            Flux::toast(variant: 'success', text: 'Data pelanggan berhasil diperbarui.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function closeForm(): void
    {
        $this->authorize('manage-customers');
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorize('manage-customers');
        $search = trim($this->search);

        return view('livewire.customers.index', [
            'customers' => Customer::query()
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('customer_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'phone', 'address', 'notes');
    }
}
