<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_return_id', 'inventory_item_id', 'quantity_returned', 'return_condition', 'notes'])]
class ReturnDetail extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_returned' => 'integer',
        ];
    }

    /**
     * Get the parent item return record.
     */
    public function itemReturn(): BelongsTo
    {
        return $this->belongsTo(ItemReturn::class);
    }

    /**
     * Get the returned inventory item.
     */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
