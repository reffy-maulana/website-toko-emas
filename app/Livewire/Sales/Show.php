<?php

namespace App\Livewire\Sales;

use App\Enums\Ability;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\SalesService;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail transaksi')]
class Show extends Component
{
    public int $saleId;

    public bool $showCancelModal = false;

    public string $cancellationReason = '';

    public bool $refundConfirmed = false;

    public bool $itemsReturned = false;

    public function mount(int $sale): void
    {
        $this->authorize('view-sales-history');
        $this->saleId = $sale;
    }

    public function openCancelForm(): void
    {
        Gate::authorize(Ability::CancelSales->value);
        $sale = Sale::query()->findOrFail($this->saleId);

        if ($sale->status !== SaleStatus::Completed) {
            $this->addError('sale', 'Hanya transaksi selesai yang dapat dibatalkan.');

            return;
        }

        $this->reset('cancellationReason', 'refundConfirmed', 'itemsReturned');
        $this->resetValidation();
        $this->showCancelModal = true;
    }

    public function cancelSale(SalesService $salesService): void
    {
        Gate::authorize(Ability::CancelSales->value);
        $validated = $this->validate([
            'cancellationReason' => ['required', 'string', 'max:2000'],
            'refundConfirmed' => ['accepted'],
            'itemsReturned' => ['accepted'],
        ]);

        $sale = Sale::query()->findOrFail($this->saleId);
        $salesService->cancel(
            $sale,
            auth()->user(),
            $validated['cancellationReason'],
            $validated['refundConfirmed'],
            $validated['itemsReturned'],
        );

        $this->showCancelModal = false;
        $this->reset('cancellationReason', 'refundConfirmed', 'itemsReturned');
        Flux::toast(variant: 'success', text: 'Transaksi dibatalkan dan barang dikembalikan ke stok tersedia.');
    }

    public function closeCancelForm(): void
    {
        Gate::authorize(Ability::CancelSales->value);
        $this->showCancelModal = false;
        $this->reset('cancellationReason', 'refundConfirmed', 'itemsReturned');
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorize('view-sales-history');
        $sale = Sale::query()
            ->with(['cashier:id,name', 'payment.creator:id,name'])
            ->findOrFail($this->saleId);

        $itemColumns = [
            'id', 'sale_id', 'inventory_item_id', 'sku_snapshot', 'item_name_snapshot', 'category_snapshot',
            'gold_purity_snapshot', 'weight_grams_snapshot', 'pricing_type_snapshot',
            'gold_price_per_gram_snapshot', 'making_fee_snapshot', 'unit_price', 'discount_amount', 'subtotal',
        ];

        if (auth()->user()->can(Ability::ViewPurchaseCosts->value)) {
            $itemColumns[] = 'purchase_cost_snapshot';
        }

        $saleItems = SaleItem::query()
            ->select($itemColumns)
            ->where('sale_id', $sale->id)
            ->orderBy('id')
            ->get();

        $sale->setRelation('items', $saleItems);

        return view('livewire.sales.show', [
            'sale' => $sale,
            'canViewCosts' => auth()->user()->can(Ability::ViewPurchaseCosts->value),
        ]);
    }
}
