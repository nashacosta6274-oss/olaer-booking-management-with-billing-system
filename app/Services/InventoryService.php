<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /** $type: in, out, or count (set to the physically counted quantity). */
    public function move(int $itemId, string $type, string $quantity, ?string $note, int $userId): void
    {
        DB::transaction(function () use ($itemId, $type, $quantity, $note, $userId) {
            $item = InventoryItem::lockForUpdate()->findOrFail($itemId);
            $old = (string) $item->quantity;
            $new = match ($type) {
                'in' => bcadd($old, $quantity, 2),
                'out' => bcsub($old, $quantity, 2),
                'count' => bcadd($quantity, '0', 2),
            };

            if (bccomp($new, '0', 2) < 0) {
                throw ValidationException::withMessages(['moveQuantity' => "Only {$old} {$item->unit} in stock."]);
            }

            $item->update(['quantity' => $new]);
            StockMovement::create([
                'inventory_item_id' => $item->id, 'user_id' => $userId, 'type' => $type,
                'change' => bcsub($new, $old, 2), 'balance' => $new, 'note' => $note,
            ]);
        });
    }
}
