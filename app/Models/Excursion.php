<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Excursion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'destination',
        'date',
        'details',
        'price',
        'bus_expense',
        'insurance_expense',
        'other_expenses',
    ];

    protected $casts = [
        'date' => 'date',
        'price' => 'integer',
        'bus_expense' => 'integer',
        'insurance_expense' => 'integer',
        'other_expenses' => 'integer',
    ];

    public function participants(): HasMany
    {
        return $this->hasMany(ExcursionParticipant::class);
    }

    public function getTotalRevenueAttribute(): int
    {
        $participants = $this->relationLoaded('participants')
            ? $this->participants
            : $this->participants()->get();

        return (int) $participants->sum(function (ExcursionParticipant $participant): int {
            $participant->setRelation('excursion', $this);

            return $participant->effective_paid_amount;
        });
    }

    public function getTotalExpectedRevenueAttribute(): int
    {
        $participants = $this->relationLoaded('participants')
            ? $this->participants
            : $this->participants()->get();

        return (int) $participants->sum(function (ExcursionParticipant $participant): int {
            $participant->setRelation('excursion', $this);

            return $participant->expected_fee;
        });
    }

    public function getTotalRemainingAttribute(): int
    {
        $participants = $this->relationLoaded('participants')
            ? $this->participants
            : $this->participants()->get();

        return (int) $participants->sum(function (ExcursionParticipant $participant): int {
            $participant->setRelation('excursion', $this);

            return $participant->remaining_amount;
        });
    }

    public function getTotalExpensesAttribute(): int
    {
        return (int) $this->bus_expense + (int) $this->insurance_expense + (int) $this->other_expenses;
    }

    public function getNetProfitAttribute(): int
    {
        return $this->total_revenue - $this->total_expenses;
    }
}
