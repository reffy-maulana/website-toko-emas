<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserAccountService
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes, User $actor): User
    {
        Gate::forUser($actor)->authorize('create', User::class);

        $attributes['email'] = mb_strtolower(trim((string) ($attributes['email'] ?? '')));
        $attributes['name'] = trim((string) ($attributes['name'] ?? ''));

        $validated = Validator::make($attributes, [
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
        ])->validate();

        return DB::transaction(function () use ($actor, $validated): User {
            $user = new User;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->role = UserRole::from($validated['role']);
            $user->password = $validated['password'];
            $user->email_verified_at = Carbon::now();
            $user->save();

            app(AuditLogService::class)->record(
                $actor,
                'user.created',
                $user,
                null,
                $this->auditValues($user),
            );

            return $user->refresh();
        });
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $subject, array $attributes, User $actor): User
    {
        Gate::forUser($actor)->authorize('update', $subject);

        if ($subject->role === UserRole::Owner) {
            throw ValidationException::withMessages([
                'user' => 'Akun owner utama dikelola melalui halaman profil.',
            ]);
        }

        $attributes['name'] = trim((string) ($attributes['name'] ?? ''));

        $validated = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Cashier->value])],
        ])->validate();

        return DB::transaction(function () use ($actor, $subject, $validated): User {
            $user = User::query()->whereKey($subject->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $user);

            if ($user->role === UserRole::Owner) {
                throw ValidationException::withMessages([
                    'user' => 'Akun owner utama tidak dapat diubah dari halaman pengguna.',
                ]);
            }

            $oldValues = $this->auditValues($user);
            $user->name = $validated['name'];
            $user->role = UserRole::from($validated['role']);

            if ($user->isDirty()) {
                $user->save();

                app(AuditLogService::class)->record(
                    $actor,
                    'user.updated',
                    $user,
                    $oldValues,
                    $this->auditValues($user),
                );
            }

            return $user->refresh();
        });
    }

    /** @return array{name: string, email: string, role: string} */
    private function auditValues(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ];
    }
}
