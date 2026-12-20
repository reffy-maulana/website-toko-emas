<?php

namespace App\Livewire\Sales;

use App\Enums\SaleStatus;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Riwayat transaksi')]
class History extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $showReceiptModal = false;

    public ?int $previewSaleId = null;

    public string $previewInvoiceNumber = '';

    public function mount(): void
    {
        $this->authorize('view-sales-history');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->authorize('view-sales-history');
        $this->reset('search', 'statusFilter', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function openReceiptPreview(int $saleId): void
    {
        $this->authorize('view-sales-history');
        $this->authorize('print-receipts');

        $sale = Sale::query()
            ->whereIn('status', [SaleStatus::Completed->value, SaleStatus::Cancelled->value])
            ->findOrFail($saleId);

        $this->previewSaleId = $sale->id;
        $this->previewInvoiceNumber = (string) $sale->invoice_number;
        $this->showReceiptModal = true;
    }

    public function closeReceiptPreview(): void
    {
        $this->authorize('view-sales-history');
        $this->showReceiptModal = false;
        $this->previewSaleId = null;
        $this->previewInvoiceNumber = '';
    }

    public function render(): View
    {
        $this->authorize('view-sales-history');
        $search = trim($this->search);
        $status = SaleStatus::tryFrom($this->statusFilter);
        $dateFrom = $this->validDate($this->dateFrom);
        $dateTo = $this->validDate($this->dateTo);

        return view('livewire.sales.history', [
            'sales' => Sale::query()
                ->with(['cashier:id,name', 'customer:id,name,customer_code'])
                ->whereIn('status', [SaleStatus::Completed->value, SaleStatus::Cancelled->value])
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('invoice_number', 'like', "%{$search}%")
                            ->orWhere('customer_name_snapshot', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('name', 'like', "%{$search}%"));
                    });
                })
                ->when($status !== null, fn (Builder $query) => $query->where('status', $status->value))
                ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('transaction_date', '>=', $dateFrom))
                ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('transaction_date', '<=', $dateTo))
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(15),
            'statuses' => [SaleStatus::Completed, SaleStatus::Cancelled],
        ]);
    }

    private function validDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value)?->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
