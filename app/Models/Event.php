<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['event_name', 'event_date', 'location', 'description', 'status'])]
class Event extends Model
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
            'event_date' => 'date',
        ];
    }

    /**
     * Get the employee assignment records for the event.
     */
    public function eventAssignments(): HasMany
    {
        return $this->hasMany(EventAssignment::class);
    }

    /**
     * Get the employees assigned to the event.
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'event_assignments')->withTimestamps();
    }

    /**
     * Get the sales recorded during the event.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Get the borrowings associated with the event.
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }
}
