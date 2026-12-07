<?php

namespace App\Livewire\MasterData;

use App\Models\GoldPrice;
use App\Models\GoldPurity;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Riwayat harga emas')]
class GoldPrices extends Component
{
    use WithPagination;

    public string $purityFilter = '';

    public bool $showModal = false;

    public string $goldPurityId = '';

    public string $sellingPricePerGram = '';

    public string $effectiveAt = '';

    public function mount(): void
    {
        $this->authorize('manage-gold-prices');
        $this->resetForm();
    }

    public function updatedPurityFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('manage-gold-prices');
        $this->resetForm();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('manage-gold-prices');

        $validated = $this->validate([
            'goldPurityId' => ['required', 'integer', Rule::exists('gold_purities', 'id')->where('is_active', true)],
            'sellingPricePerGram' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'effectiveAt' => ['required', 'date_format:Y-m-d\\TH:i'],
        ]);

        $effectiveAt = Carbon::parse($validated['effectiveAt']);
        $duplicate = GoldPrice::query()
            ->where('gold_purity_id', $validated['goldPurityId'])
            ->where('effective_at', $effectiveAt)
            ->exists();

        if ($duplicate) {
            $this->addError('effectiveAt', 'Harga untuk kadar dan waktu ini sudah tercatat.');

            return;
        }

        GoldPrice::query()->create([
            'gold_purity_id' => $validated['goldPurityId'],
            'selling_price_per_gram' => $validated['sellingPricePerGram'],
            'effective_at' => $effectiveAt,
            'created_by' => auth()->id(),
        ]);

        $this->showModal = false;
        $this->resetForm();
        Flux::toast(variant: 'success', text: 'Harga emas berhasil dicatat. Riwayat lama tetap tersimpan.');
    }

    public function closeForm(): void
    {
        $this->authorize('manage-gold-prices');
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorize('manage-gold-prices');

        return view('livewire.master-data.gold-prices', [
            'activePurities' => GoldPurity::query()
                ->where('is_active', true)
                ->orderByDesc('karat')
                ->orderBy('name')
                ->get(),
            'allPurities' => GoldPurity::query()
                ->orderByDesc('karat')
                ->orderBy('name')
                ->get(),
            'goldPrices' => GoldPrice::query()
                ->with(['goldPurity', 'creator'])
                ->when($this->purityFilter !== '', function (Builder $query): void {
                    $query->where('gold_purity_id', $this->purityFilter);
                })
                ->orderByDesc('effective_at')
                ->paginate(15),
        ]);
    }

    private function resetForm(): void
    {
        $this->goldPurityId = '';
        $this->sellingPricePerGram = '';
        $this->effectiveAt = now()->format('Y-m-d\TH:i');
    }
}
