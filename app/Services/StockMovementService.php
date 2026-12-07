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
    ): StockMovement {
        $movement = new StockMovement([
            'movement_type' => $type,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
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
