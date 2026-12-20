<?php

namespace App\Services;

use App\Enums\Ability;
use App\Enums\InventoryPricingType;
use App\Enums\InventoryStatus;
use App\Enums\InventoryUnit;
use App\Enums\StockMovementType;
use App\Models\GoldPrice;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class InventoryService
{
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly StockMovementService $stockMovementService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes, ?UploadedFile $image, User $actor): InventoryItem
    {
        Gate::forUser($actor)->authorize(Ability::ManageInventory->value);
        $this->validatePricingAttributes($attributes);

        if (! $actor->can(Ability::ViewPurchaseCosts->value)) {
            $attributes['purchase_cost'] = null;
        }

        $imagePath = $image?->store('inventory', 'public');

        if ($image !== null && $imagePath === false) {
            throw new RuntimeException('Foto barang tidak dapat disimpan.');
        }

        try {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                try {
                    return DB::transaction(function () use ($attributes, $actor, $imagePath): InventoryItem {
                        $quantity = max(0, (int) ($attributes['quantity'] ?? 1));
                        $unit = InventoryUnit::tryFrom((string) ($attributes['unit'] ?? InventoryUnit::Pcs->value)) ?? InventoryUnit::Pcs;
                        $isActive = (bool) ($attributes['is_active'] ?? true);
                        $derivedStatus = $this->deriveStatus($quantity, $isActive);

                        $item = InventoryItem::query()->create([
                            ...$attributes,
                            'sku' => 'EM-'.Str::upper(Str::random(12)),
                            'qr_token' => (string) Str::uuid(),
                            'quantity' => $quantity,
                            'unit' => $unit,
                            'is_active' => $isActive,
                            'pricing_type' => InventoryPricingType::from((string) $attributes['pricing_type']),
                            'fixed_selling_price' => $attributes['pricing_type'] === InventoryPricingType::Fixed->value
                                ? $attributes['fixed_selling_price']
                                : null,
                            'total_selling_price_override' => $attributes['pricing_type'] === InventoryPricingType::Fixed->value
                                ? null
                                : ($attributes['total_selling_price_override'] ?? null),
                            'making_fee' => $attributes['pricing_type'] === InventoryPricingType::Fixed->value
                                ? 0
                                : (int) ($attributes['making_fee'] ?? 0),
                            'image_path' => $imagePath,
                            'status' => $derivedStatus,
                            'created_by' => $actor->getKey(),
                        ]);

                        $this->stockMovementService->record(
                            $item,
                            StockMovementType::StockIn,
                            null,
                            $derivedStatus,
                            $actor,
                            "Penerimaan awal barang ({$quantity} {$unit->label()}).",
                            null,
                            0,
                            $quantity,
                        );

                        $this->auditLogService->record($actor, 'inventory.created', $item, null, $this->auditValues($item));

                        return $item;
                    });
                } catch (QueryException $exception) {
                    if (! $this->isIdentifierCollision($exception) || $attempt === 4) {
                        throw $exception;
                    }
                }
            }

            throw new InvalidArgumentException('SKU tidak dapat dibuat. Coba simpan kembali.');
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $attributes */
    public function update(
        InventoryItem $item,
        array $attributes,
        ?UploadedFile $image,
        bool $removeImage,
        User $actor,
        ?string $stockReason = null,
    ): InventoryItem {
        Gate::forUser($actor)->authorize(Ability::ManageInventory->value);
        $this->validatePricingAttributes($attributes);

        $imagePath = $image?->store('inventory', 'public');

        if ($image !== null && $imagePath === false) {
            throw new RuntimeException('Foto barang tidak dapat disimpan.');
        }
        $previousImagePath = null;

        try {
            $updatedItem = DB::transaction(function () use ($attributes, $actor, $imagePath, $item, $removeImage, $stockReason, &$previousImagePath): InventoryItem {
                $lockedItem = InventoryItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
                $previousImagePath = $lockedItem->image_path;
                $previousStatus = $lockedItem->status;
                $previousQuantity = (int) $lockedItem->quantity;

                $oldValues = $this->auditValues($lockedItem);
                $quantity = array_key_exists('quantity', $attributes) ? max(0, (int) $attributes['quantity']) : $previousQuantity;
                $unit = array_key_exists('unit', $attributes)
                    ? (InventoryUnit::tryFrom((string) $attributes['unit']) ?? $lockedItem->unit)
                    : $lockedItem->unit;
                $isActive = array_key_exists('is_active', $attributes) ? (bool) $attributes['is_active'] : $lockedItem->is_active;
                $derivedStatus = $this->deriveStatus($quantity, $isActive);

                $attributes['quantity'] = $quantity;
                $attributes['unit'] = $unit;
                $attributes['is_active'] = $isActive;
                $attributes['status'] = $derivedStatus;
                $attributes['pricing_type'] = InventoryPricingType::from((string) $attributes['pricing_type']);
                $attributes['fixed_selling_price'] = $attributes['pricing_type'] === InventoryPricingType::Fixed
                    ? $attributes['fixed_selling_price']
                    : null;
                $attributes['total_selling_price_override'] = $attributes['pricing_type'] === InventoryPricingType::Fixed
                    ? null
                    : ($attributes['total_selling_price_override'] ?? null);
                $attributes['making_fee'] = $attributes['pricing_type'] === InventoryPricingType::Fixed
                    ? 0
                    : (int) ($attributes['making_fee'] ?? 0);

                if ($actor->can(Ability::ViewPurchaseCosts->value)) {
                    $attributes['purchase_cost'] = $attributes['purchase_cost'] ?? null;
                } else {
                    unset($attributes['purchase_cost']);
                }

                if ($imagePath !== null) {
                    $attributes['image_path'] = $imagePath;
                } elseif ($removeImage) {
                    $attributes['image_path'] = null;
                }

                $attributes['updated_by'] = $actor->getKey();
                $lockedItem->fill($attributes)->save();

                if ($quantity !== $previousQuantity) {
                    $reason = trim((string) $stockReason);
                    if ($reason === '') {
                        $reason = "Koreksi stok dari {$previousQuantity} menjadi {$quantity} {$unit->label()}.";
                    }

                    $this->stockMovementService->record(
                        $lockedItem,
                        StockMovementType::Adjustment,
                        $previousStatus,
                        $derivedStatus,
                        $actor,
                        $reason,
                        null,
                        $previousQuantity,
                        $quantity,
                    );
                }

                $this->auditLogService->record($actor, 'inventory.updated', $lockedItem, $oldValues, $this->auditValues($lockedItem));

                return $lockedItem;
            });
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        if (($imagePath !== null || $removeImage) && $previousImagePath !== null) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return $updatedItem;
    }

    public function changeStatus(
        InventoryItem $item,
        InventoryStatus $newStatus,
        string $reason,
        User $actor,
    ): InventoryItem {
        Gate::forUser($actor)->authorize(Ability::ManageInventory->value);
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['statusReason' => 'Tuliskan alasan perubahan status (maksimal 1.000 karakter).']);
        }

        return DB::transaction(function () use ($actor, $item, $newStatus, $reason): InventoryItem {
            $lockedItem = InventoryItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $previousStatus = $lockedItem->status;

            if ($previousStatus === InventoryStatus::Sold || $newStatus === InventoryStatus::Sold) {
                throw ValidationException::withMessages(['status' => 'Status terjual hanya dapat dicatat oleh proses penjualan.']);
            }

            $movementType = $this->movementTypeFor($previousStatus, $newStatus);
            $oldValues = ['status' => $previousStatus->value];

            $lockedItem->forceFill([
                'status' => $newStatus,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->stockMovementService->record($lockedItem, $movementType, $previousStatus, $newStatus, $actor, $reason);
            $this->auditLogService->record($actor, 'inventory.status_changed', $lockedItem, $oldValues, ['status' => $newStatus->value, 'reason' => $reason]);

            return $lockedItem;
        });
    }

    public function delete(InventoryItem $item, User $actor): void
    {
        Gate::forUser($actor)->authorize(Ability::ManageInventory->value);

        if ($item->saleItems()->exists()) {
            throw ValidationException::withMessages([
                'delete' => 'Barang tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.',
            ]);
        }

        $imagePath = $item->image_path;

        DB::transaction(function () use ($actor, $item): void {
            $locked = InventoryItem::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->saleItems()->exists()) {
                throw ValidationException::withMessages([
                    'delete' => 'Barang tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.',
                ]);
            }

            $this->auditLogService->record($actor, 'inventory.deleted', $locked, $this->auditValues($locked), null);

            DB::table('stock_movements')
                ->where('inventory_item_id', $locked->getKey())
                ->delete();

            $locked->delete();
        });

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }
    }

    public function sellingPriceFor(InventoryItem $item): ?int
    {
        if ($item->pricing_type === InventoryPricingType::Fixed) {
            return $item->fixed_selling_price;
        }

        $goldPrice = GoldPrice::latestEffectiveFor($item->gold_purity_id);

        if ($goldPrice === null && $item->total_selling_price_override === null) {
            return null;
        }

        return $this->pricingService->weightBasedPrice(
            (string) $item->weight_grams,
            $goldPrice->selling_price_per_gram ?? 0,
            $item->making_fee,
            $item->total_selling_price_override,
        );
    }

    public function pricePreview(
        string $pricingType,
        string $weightGrams,
        string $goldPurityId,
        ?string $fixedSellingPrice,
        ?string $totalSellingPriceOverride,
        ?string $makingFee,
    ): ?int {
        $type = InventoryPricingType::tryFrom($pricingType);

        if ($type === InventoryPricingType::Fixed) {
            return $fixedSellingPrice !== null && preg_match('/^\d+$/D', $fixedSellingPrice)
                ? (int) $fixedSellingPrice
                : null;
        }

        if ($type !== InventoryPricingType::PerGram || ! ctype_digit($goldPurityId)) {
            return null;
        }

        $override = $totalSellingPriceOverride !== null && preg_match('/^\d+$/D', $totalSellingPriceOverride)
            ? (int) $totalSellingPriceOverride
            : null;
        $goldPrice = GoldPrice::latestEffectiveFor((int) $goldPurityId);

        if ($goldPrice === null && $override === null) {
            return null;
        }

        try {
            return $this->pricingService->weightBasedPrice(
                $weightGrams,
                $goldPrice->selling_price_per_gram ?? 0,
                $makingFee !== null && preg_match('/^\d+$/D', $makingFee) ? (int) $makingFee : 0,
                $override,
            );
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** @param array<string, mixed> $attributes */
    private function validatePricingAttributes(array $attributes): void
    {
        $type = InventoryPricingType::tryFrom((string) ($attributes['pricing_type'] ?? ''));

        if ($type === null) {
            throw ValidationException::withMessages(['pricingType' => 'Jenis harga tidak valid.']);
        }

        $weight = (string) ($attributes['weight_grams'] ?? '');

        if (! preg_match('/^(?:0|[1-9]\d{0,6})(?:\.\d{1,3})?$/D', $weight) || (float) $weight <= 0) {
            throw ValidationException::withMessages(['weightGrams' => 'Berat harus lebih dari 0 gram dengan maksimal tiga angka desimal.']);
        }

        foreach (['purchase_cost', 'fixed_selling_price', 'total_selling_price_override', 'making_fee'] as $field) {
            $value = $attributes[$field] ?? null;

            if ($value !== null && (! is_numeric($value) || (int) $value < 0 || (string) (int) $value !== (string) $value)) {
                throw ValidationException::withMessages([$field => 'Nilai harus berupa Rupiah bulat yang tidak negatif.']);
            }
        }

        if ($type === InventoryPricingType::Fixed && ($attributes['fixed_selling_price'] ?? null) === null) {
            throw ValidationException::withMessages(['fixedSellingPrice' => 'Harga tetap wajib diisi.']);
        }
    }

    private function movementTypeFor(InventoryStatus $previous, InventoryStatus $next): StockMovementType
    {
        return match ([$previous, $next]) {
            [InventoryStatus::Available, InventoryStatus::Reserved] => StockMovementType::Reservation,
            [InventoryStatus::Reserved, InventoryStatus::Available] => StockMovementType::ReservationRelease,
            [InventoryStatus::Available, InventoryStatus::Damaged],
            [InventoryStatus::Reserved, InventoryStatus::Damaged] => StockMovementType::Damaged,
            [InventoryStatus::Available, InventoryStatus::Inactive],
            [InventoryStatus::Damaged, InventoryStatus::Available],
            [InventoryStatus::Damaged, InventoryStatus::Inactive],
            [InventoryStatus::Inactive, InventoryStatus::Available] => StockMovementType::Adjustment,
            default => throw ValidationException::withMessages(['status' => 'Perubahan status tersebut tidak diizinkan.']),
        };
    }

    private function isIdentifierCollision(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'inventory_items.sku')
            || str_contains($message, 'inventory_items.qr_token')
            || str_contains($message, 'inventory_items_sku_unique')
            || str_contains($message, 'inventory_items_qr_token_unique');
    }

    private function deriveStatus(int $quantity, bool $isActive): InventoryStatus
    {
        if (! $isActive) {
            return InventoryStatus::Inactive;
        }

        return $quantity === 0 ? InventoryStatus::Sold : InventoryStatus::Available;
    }

    /** @return array<string, mixed> */
    private function auditValues(InventoryItem $item): array
    {
        return [
            'sku' => $item->sku,
            'name' => $item->name,
            'category_id' => $item->category_id,
            'gold_purity_id' => $item->gold_purity_id,
            'supplier_id' => $item->supplier_id,
            'weight_grams' => (string) $item->weight_grams,
            'quantity' => (int) $item->quantity,
            'unit' => $item->unit->value,
            'is_active' => (bool) $item->is_active,
            'pricing_type' => $item->pricing_type->value,
            'fixed_selling_price' => $item->fixed_selling_price,
            'total_selling_price_override' => $item->total_selling_price_override,
            'making_fee' => $item->making_fee,
            'image_path' => $item->image_path,
            'received_at' => $item->received_at->toIso8601String(),
            'status' => $item->status->value,
            'notes' => $item->notes,
        ];
    }
}
