<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserAccountService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Pengguna')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $role = UserRole::Cashier->value;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', User::class);
        $this->resetForm();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('update', $user);

        abort_if($user->role === UserRole::Owner, 403);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->password = '';
        $this->password_confirmation = '';
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(UserAccountService $userAccountService): void
    {
        if ($this->editingId === null) {
            Gate::authorize('create', User::class);
            $this->email = mb_strtolower(trim($this->email));

            $validated = $this->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
                'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Cashier->value])],
                'password' => [
                    'required',
                    'string',
                    'confirmed',
                    Password::min(12)->mixedCase()->letters()->numbers()->symbols(),
                ],
                'password_confirmation' => ['required', 'string', 'same:password'],
            ]);

            $userAccountService->create($validated, auth()->user());
            Flux::toast(variant: 'success', text: 'Akun pengguna berhasil dibuat.');
        } else {
            $user = User::query()->findOrFail($this->editingId);
            Gate::authorize('update', $user);

            $validated = $this->validate([
                'name' => ['required', 'string', 'max:255'],
                'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Cashier->value])],
            ]);

            $userAccountService->update($user, $validated, auth()->user());
            Flux::toast(variant: 'success', text: 'Data pengguna berhasil diperbarui.');
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function closeForm(): void
    {
        Gate::authorize('manage-users');
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', User::class);
        $search = mb_substr(trim($this->search), 0, 120);

        return view('livewire.users.index', [
            'users' => User::query()
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->orderBy('role')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'email', 'password', 'password_confirmation');
        $this->role = UserRole::Cashier->value;
    }
}
