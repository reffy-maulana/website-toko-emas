<?php

namespace App\Livewire\MasterData;

use App\Models\GoldPrice;
use App\Models\GoldPurity;
use App\Services\GoldPriceService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

    public bool $showDeleteModal = false;

    public ?int $deletingId = null;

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

    public function save(GoldPriceService $goldPriceService): void
    {
        $this->authorize('manage-gold-prices');

        $validated = $this->validate([
            'goldPurityId' => ['required', 'integer', Rule::exists('gold_purities', 'id')->where('is_active', true)],
            'sellingPricePerGram' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'effectiveAt' => ['required', 'date_format:Y-m-d\\TH:i'],
        ]);

        $effectiveAt = Carbon::parse($validated['effectiveAt']);
        $goldPriceService->record(
            (int) $validated['goldPurityId'],
            (int) $validated['sellingPricePerGram'],
            $effectiveAt,
            auth()->user(),
        );

        $this->showModal = false;
        $this->resetForm();
        $this->resetPage();
        Flux::toast(variant: 'success', text: 'Harga emas berhasil dicatat. Riwayat lama tetap tersimpan.');
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('manage-gold-prices');
        GoldPrice::query()->findOrFail($id);
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->authorize('manage-gold-prices');
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function deletePrice(GoldPriceService $goldPriceService): void
    {
        $this->authorize('manage-gold-prices');

        if ($this->deletingId === null) {
            return;
        }

        $goldPrice = GoldPrice::query()->findOrFail($this->deletingId);
        $goldPriceService->delete($goldPrice, auth()->user());

        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->resetPage();
        Flux::toast(variant: 'success', text: 'Catatan harga emas berhasil dihapus.');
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

        $now = Carbon::now();
        $allPurities = GoldPurity::query()
            ->orderByDesc('karat')
            ->orderBy('name')
            ->get();
        $activePurities = $allPurities->where('is_active', true)->values();

        $allHistory = GoldPrice::query()
            ->with('goldPurity:id,name')
            ->when($this->purityFilter !== '', fn (Builder $query) => $query->where('gold_purity_id', (int) $this->purityFilter))
            ->orderBy('effective_at')
            ->orderBy('id')
            ->get();

        $deltaById = [];
        $activeIdByPurity = [];
        $previousByPurity = [];

        foreach ($allHistory as $record) {
            $purityId = (int) $record->gold_purity_id;
            $previous = $previousByPurity[$purityId] ?? null;

            if ($previous === null) {
                $deltaById[$record->id] = ['diff' => null, 'percent' => null];
            } else {
                $diff = $record->selling_price_per_gram - $previous->selling_price_per_gram;
                $percent = $previous->selling_price_per_gram > 0
                    ? round(($diff / $previous->selling_price_per_gram) * 100, 2)
                    : null;
                $deltaById[$record->id] = ['diff' => $diff, 'percent' => $percent];
            }

            $previousByPurity[$purityId] = $record;

            if ($record->effective_at->lessThanOrEqualTo($now)) {
                $activeIdByPurity[$purityId] = $record->id;
            }
        }

        $summaryCards = $this->buildSummaryCards($activePurities, $allHistory, $deltaById, $activeIdByPurity, $now);
        $chartPayload = $this->buildChartPayload($allHistory);

        $goldPrices = GoldPrice::query()
            ->with(['goldPurity', 'creator'])
            ->when($this->purityFilter !== '', function (Builder $query): void {
                $query->where('gold_purity_id', (int) $this->purityFilter);
            })
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->paginate(15);

        $deletingPrice = $this->deletingId !== null
            ? GoldPrice::query()->with('goldPurity:id,name')->find($this->deletingId)
            : null;

        return view('livewire.master-data.gold-prices', [
            'activePurities' => $activePurities,
            'allPurities' => $allPurities,
            'goldPrices' => $goldPrices,
            'summaryCards' => $summaryCards,
            'chartLabels' => $chartPayload['labels'],
            'chartDatasets' => $chartPayload['datasets'],
            'deltaById' => $deltaById,
            'activeIdByPurity' => $activeIdByPurity,
            'deletingPrice' => $deletingPrice,
            'now' => $now,
        ]);
    }

    /**
     * @param  Collection<int, GoldPurity>  $activePurities
     * @param  Collection<int, GoldPrice>  $allHistory
     * @param  array<int, array{diff: int|null, percent: float|null}>  $deltaById
     * @param  array<int, int>  $activeIdByPurity
     * @return array<int, array{purity: GoldPurity, current: GoldPrice|null, diff: int|null, percent: float|null, count: int}>
     */
    private function buildSummaryCards(
        Collection $activePurities,
        Collection $allHistory,
        array $deltaById,
        array $activeIdByPurity,
        Carbon $now,
    ): array {
        $puritiesToShow = $this->purityFilter !== ''
            ? $activePurities->where('id', (int) $this->purityFilter)->values()
            : $activePurities;

        $cards = [];
        foreach ($puritiesToShow as $purity) {
            $historyForPurity = $allHistory->where('gold_purity_id', $purity->id);
            $activeId = $activeIdByPurity[$purity->id] ?? null;
            $current = $activeId !== null
                ? $historyForPurity->firstWhere('id', $activeId)
                : $historyForPurity->filter(fn (GoldPrice $item): bool => $item->effective_at->lessThanOrEqualTo($now))->last();

            $delta = $current !== null ? ($deltaById[$current->id] ?? ['diff' => null, 'percent' => null]) : ['diff' => null, 'percent' => null];

            $cards[] = [
                'purity' => $purity,
                'current' => $current,
                'diff' => $delta['diff'],
                'percent' => $delta['percent'],
                'count' => $historyForPurity->count(),
            ];
        }

        return $cards;
    }

    /**
     * @param  Collection<int, GoldPrice>  $allHistory
     * @return array{labels: list<string>, datasets: list<array{label: string, data: list<int|null>}>}
     */
    private function buildChartPayload(Collection $allHistory): array
    {
        if ($allHistory->isEmpty()) {
            return ['labels' => [], 'datasets' => []];
        }

        $uniqueTimestamps = $allHistory
            ->map(fn (GoldPrice $item): string => $item->effective_at->format('Y-m-d H:i'))
            ->unique()
            ->values();

        $labels = [];
        foreach ($uniqueTimestamps as $ts) {
            $labels[] = Carbon::createFromFormat('Y-m-d H:i', $ts)->format('d/m/y H:i');
        }

        $groupedByPurity = $allHistory->groupBy('gold_purity_id');
        $datasets = [];

        foreach ($groupedByPurity as $items) {
            $purityName = $items->first()?->goldPurity->name ?? 'Kadar';
            $byTimestamp = $items->keyBy(fn (GoldPrice $item): string => $item->effective_at->format('Y-m-d H:i'));

            $data = [];
            foreach ($uniqueTimestamps as $ts) {
                $match = $byTimestamp->get($ts);
                $data[] = $match !== null ? $match->selling_price_per_gram : null;
            }

            $datasets[] = [
                'label' => $purityName,
                'data' => $data,
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }

    private function resetForm(): void
    {
        $this->goldPurityId = '';
        $this->sellingPricePerGram = '';
        $this->effectiveAt = now()->format('Y-m-d\TH:i');
    }
}
