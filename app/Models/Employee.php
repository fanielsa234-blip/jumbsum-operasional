<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'name', 'phone', 'address', 'status'])]
class Employee extends Model
{
    use HasFactory;

    /**
     * Get the user account associated with the employee.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the event assignment pivot records for the employee.
     */
    public function eventAssignments(): HasMany
    {
        return $this->hasMany(EventAssignment::class);
    }

    /**
     * Get the events assigned to the employee.
     */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_assignments')->withTimestamps();
    }

    /**
     * Get the sales recorded by the employee.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Get the borrowings associated with the employee.
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    /**
     * Get the daily wage records for the employee.
     */
    public function dailyWages(): HasMany
    {
        return $this->hasMany(DailyWage::class);
    }

    /**
     * Calculate total saved daily wages for the employee.
     */
    public function getTotalWage(): float
    {
        return (float) $this->dailyWages()->sum('wage_amount');
    }
}
