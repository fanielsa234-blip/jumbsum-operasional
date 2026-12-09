<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['item_name', 'description', 'stock', 'condition'])]
class InventoryItem extends Model
{
    use HasFactory;

    /**
     * Available inventory condition options mapped to Indonesian display labels.
     *
     * @var array<string, string>
     */
    public const CONDITIONS = [
        'baik' => 'Baik / Layak Pakai',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'rusak' => 'Rusak',
        'hilang' => 'Hilang',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock' => 'integer',
        ];
    }

    /**
     * Get the Indonesian display label for the item's condition.
     */
    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->condition] ?? ucfirst(str_replace('_', ' ', $this->condition));
    }

    /**
     * Get the semantic badge variant for the item's condition.
     */
    public function conditionBadgeVariant(): string
    {
        return match ($this->condition) {
            'baik' => 'success',
            'perlu_perbaikan' => 'warning',
            'rusak', 'hilang' => 'danger',
            default => 'neutral',
        };
    }

    /**
     * Get the borrowing detail records referencing this item.
     */
    public function borrowingDetails(): HasMany
    {
        return $this->hasMany(BorrowingDetail::class);
    }

    /**
     * Get the return detail records referencing this item.
     */
    public function returnDetails(): HasMany
    {
        return $this->hasMany(ReturnDetail::class);
    }
}
