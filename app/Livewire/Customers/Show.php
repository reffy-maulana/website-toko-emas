<?php

namespace App\Livewire\Customers;

use App\Enums\SaleStatus;
use App\Models\Customer;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail pelanggan')]
class Show extends Component
{
    public int $customerId;

    public function mount(int $customer): void
    {
        $this->authorize('manage-customers');
        $this->customerId = $customer;
    }

    public function render(): View
    {
        $this->authorize('manage-customers');
        $customer = Customer::query()->findOrFail($this->customerId);
        $completedSales = $customer->sales()->where('status', SaleStatus::Completed->value);

        return view('livewire.customers.show', [
            'customer' => $customer,
            'completedTransactions' => (clone $completedSales)->count(),
            'totalPurchaseValue' => (int) (clone $completedSales)->sum('grand_total'),
            'sales' => $completedSales
                ->with('cashier')
                ->withCount('items')
                ->orderByDesc('transaction_date')
                ->paginate(10),
        ]);
    }
}
