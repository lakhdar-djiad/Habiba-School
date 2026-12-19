<?php

namespace App\Models;

use Database\Factories\EmployeePaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayment extends Model
{
    /** @use HasFactory<EmployeePaymentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'recorded_by',
        'total_sessions',
        'total_revenue',
        'commission_percentage',
        'expected_salary',
        'amount_paid',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_sessions' => 'integer',
            'total_revenue' => 'integer',
            'commission_percentage' => 'integer',
            'expected_salary' => 'integer',
            'amount_paid' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'employee_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'employee_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
