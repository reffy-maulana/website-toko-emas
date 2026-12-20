<?php

namespace App\Services;

use App\Enums\Ability;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /** @param array{name: string, phone?: string|null, address?: string|null, notes?: string|null} $attributes */
    public function create(array $attributes, User $actor): Customer
    {
        $this->authorizeQuickCreate($actor);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return DB::transaction(fn (): Customer => Customer::query()->create([
                    ...$attributes,
                    'customer_code' => 'CUS-'.Str::upper(Str::random(12)),
                ]));
            } catch (QueryException $exception) {
                $message = strtolower($exception->getMessage());

                if (
                    (! str_contains($message, 'customers.customer_code') && ! str_contains($message, 'customers_customer_code_unique'))
                    || $attempt === 4
                ) {
                    throw $exception;
                }
            }
        }

        throw ValidationException::withMessages(['name' => 'Kode pelanggan tidak dapat dibuat. Coba kembali.']);
    }

    /** @param array{name: string, phone?: string|null, address?: string|null, notes?: string|null} $attributes */
    public function update(Customer $customer, array $attributes, User $actor): Customer
    {
        Gate::forUser($actor)->authorize(Ability::ManageCustomers->value);

        $customer->fill($attributes)->save();

        return $customer;
    }

    public function delete(Customer $customer, User $actor): void
    {
        Gate::forUser($actor)->authorize(Ability::ManageCustomers->value);

        if ($customer->sales()->exists() || $customer->buybacks()->exists()) {
            throw ValidationException::withMessages([
                'delete' => 'Pelanggan tidak dapat dihapus karena sudah memiliki riwayat transaksi atau buyback.',
            ]);
        }

        DB::transaction(function () use ($customer, $actor): void {
            $snapshot = [
                'customer_code' => $customer->customer_code,
                'name' => $customer->name,
                'phone' => $customer->phone,
            ];

            $this->auditLogService->record($actor, 'customer.deleted', $customer, $snapshot, null);
            $customer->delete();
        });
    }

    private function authorizeQuickCreate(User $actor): void
    {
        if (
            ! $actor->can(Ability::ManageCustomers->value)
            && ! $actor->can(Ability::ManageBasicCustomers->value)
        ) {
            abort(403);
        }
    }
}
