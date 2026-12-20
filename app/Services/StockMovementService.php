<?php

namespace App\Services;

use App\Enums\InventoryStatus;
use App\Enums\StockMovementType;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StockMovementService
{
    public function record(
        InventoryItem $item,
        StockMovementType $type,
        ?InventoryStatus $previousStatus,
        InventoryStatus $newStatus,
        User $actor,
        ?string $notes = null,
        ?Model $reference = null,
        ?int $previousQuantity = null,
        ?int $newQuantity = null,
    ): StockMovement {
        $quantityDelta = ($previousQuantity !== null && $newQuantity !== null)
            ? $newQuantity - $previousQuantity
            : 0;

        $movement = new StockMovement([
            'movement_type' => $type,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'previous_quantity' => $previousQuantity,
            'new_quantity' => $newQuantity,
            'quantity_delta' => $quantityDelta,
            'notes' => $notes,
            'created_by' => $actor->getKey(),
        ]);

        if ($reference !== null) {
            $movement->reference()->associate($reference);
        }

        $item->stockMovements()->save($movement);

        return $movement;
    }
}
