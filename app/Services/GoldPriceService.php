<?php

namespace App\Services;

use App\Enums\Ability;
use App\Models\GoldPrice;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GoldPriceService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function record(int $goldPurityId, int $sellingPricePerGram, CarbonInterface $effectiveAt, User $actor): GoldPrice
    {
        Gate::forUser($actor)->authorize(Ability::ManageGoldPrices->value);

        $duplicate = GoldPrice::query()
            ->where('gold_purity_id', $goldPurityId)
            ->where('effective_at', $effectiveAt)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'effectiveAt' => 'Harga untuk kadar dan waktu ini sudah tercatat.',
            ]);
        }

        return DB::transaction(function () use ($actor, $effectiveAt, $goldPurityId, $sellingPricePerGram): GoldPrice {
            $goldPrice = GoldPrice::query()->create([
                'gold_purity_id' => $goldPurityId,
                'selling_price_per_gram' => $sellingPricePerGram,
                'effective_at' => $effectiveAt,
                'created_by' => $actor->getKey(),
            ]);

            $this->auditLogService->record($actor, 'gold-price.created', $goldPrice, null, [
                'gold_purity_id' => $goldPrice->gold_purity_id,
                'selling_price_per_gram' => $goldPrice->selling_price_per_gram,
                'effective_at' => $goldPrice->effective_at->toIso8601String(),
            ]);

            return $goldPrice;
        });
    }

    public function delete(GoldPrice $goldPrice, User $actor): void
    {
        Gate::forUser($actor)->authorize(Ability::ManageGoldPrices->value);

        DB::transaction(function () use ($actor, $goldPrice): void {
            $snapshot = [
                'gold_purity_id' => $goldPrice->gold_purity_id,
                'selling_price_per_gram' => $goldPrice->selling_price_per_gram,
                'effective_at' => $goldPrice->effective_at->toIso8601String(),
            ];

            $this->auditLogService->record($actor, 'gold-price.deleted', $goldPrice, $snapshot, null);
            $goldPrice->delete();
        });
    }
}
