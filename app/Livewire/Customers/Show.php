<?php

namespace App\Livewire\Customers;

use App\Enums\Ability;
use App\Enums\SaleStatus;
use App\Models\Buyback;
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
        $canViewBuybacks = auth()->user()->can(Ability::ManageBuybacks->value);
        $buybacksQuery = $canViewBuybacks
            ? Buyback::query()->where('customer_id', $customer->id)
            : null;

        return view('livewire.customers.show', [
            'customer' => $customer,
            'completedTransactions' => (clone $completedSales)->count(),
            'totalPurchaseValue' => (int) (clone $completedSales)->sum('grand_total'),
            'sales' => $completedSales
                ->with('cashier')
                ->withCount('items')
                ->orderByDesc('transaction_date')
                ->paginate(10),
            'canViewBuybacks' => $canViewBuybacks,
            'buybackCount' => $buybacksQuery !== null ? (clone $buybacksQuery)->count() : 0,
            'buybackTotal' => $buybacksQuery !== null ? (int) (clone $buybacksQuery)->sum('total_amount') : 0,
            'buybacks' => $buybacksQuery !== null
                ? (clone $buybacksQuery)
                    ->orderByDesc('transaction_date')
                    ->orderByDesc('id')
                    ->limit(20)
                    ->get()
                : collect(),
        ]);
    }
}
