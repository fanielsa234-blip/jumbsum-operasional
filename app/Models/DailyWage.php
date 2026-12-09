<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'recorded_by', 'work_date', 'wage_amount', 'description', 'payment_status'])]
class DailyWage extends Model
{
    use HasFactory;

    public const STATUS_UNPAID = 'belum_dibayar';

    public const STATUS_PAID = 'sudah_dibayar';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'wage_amount' => 'decimal:2',
        ];
    }

    /**
     * Get the human-readable Indonesian label for the wage payment status.
     */
    public function paymentStatusLabel(): string
    {
        return $this->payment_status === self::STATUS_PAID
            ? 'Sudah Dibayar'
            : 'Belum Dibayar';
    }

    /**
     * Get the employee receiving the wage.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the user who recorded the wage.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
