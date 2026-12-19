<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExcursionParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'excursion_id',
        'first_name',
        'last_name',
        'phone',
        'custom_price',
        'discount',
        'is_paid',
        'amount_paid',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'custom_price' => 'integer',
        'discount' => 'integer',
        'is_paid' => 'boolean',
        'amount_paid' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function excursion(): BelongsTo
    {
        return $this->belongsTo(Excursion::class);
    }

    public function getBasePriceAttribute(): int
    {
        return max(0, (int) ($this->custom_price ?? $this->excursion?->price ?? 0));
    }

    public function getExpectedFeeAttribute(): int
    {
        return max(0, $this->base_price - max(0, (int) ($this->discount ?? 0)));
    }

    public function getEffectivePaidAmountAttribute(): int
    {
        if ($this->amount_paid !== null) {
            return max(0, (int) $this->amount_paid);
        }

        return $this->is_paid ? $this->expected_fee : 0;
    }

    public function getRemainingAmountAttribute(): int
    {
        return max(0, $this->expected_fee - $this->effective_paid_amount);
    }

    public function getPaymentStatusAttribute(): string
    {
        $paid = $this->effective_paid_amount;
        $expected = $this->expected_fee;

        if ($expected === 0) {
            return $this->is_paid ? 'paid' : 'unpaid';
        }

        if ($paid >= $expected) {
            return 'paid';
        }

        if ($paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }
}
