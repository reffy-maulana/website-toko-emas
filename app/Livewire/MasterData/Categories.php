<?php

namespace App\Livewire\MasterData;

use App\Models\Category;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Kategori barang')]
class Categories extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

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

        $category = Category::query()->findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->code = $category->code;
        $this->description = $category->description ?? '';
        $this->isActive = $category->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('manage-master-data');
        $this->name = trim($this->name);
        $this->code = Str::slug($this->code);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash:ascii', Rule::unique('categories', 'code')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'isActive' => ['required', 'boolean'],
        ]);

        $category = $this->editingId === null
            ? new Category
            : Category::query()->findOrFail($this->editingId);

        $category->fill([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'is_active' => $validated['isActive'],
        ]);
        $category->save();

        $this->showModal = false;
        $this->resetForm();
        Flux::toast(variant: 'success', text: 'Kategori berhasil disimpan.');
    }

    public function toggleStatus(int $id): void
    {
        $this->authorize('manage-master-data');

        $category = Category::query()->findOrFail($id);
        $category->is_active = ! $category->is_active;
        $category->save();

        Flux::toast(variant: 'success', text: $category->is_active ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.');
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

        return view('livewire.master-data.categories', [
            'categories' => Category::query()
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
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
        $this->code = '';
        $this->description = '';
        $this->isActive = true;
    }
}
