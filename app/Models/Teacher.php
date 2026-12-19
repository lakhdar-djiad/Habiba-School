<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'bio',
        'preferred_language',
        'commission_percentage',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'commission_percentage' => 'integer',
        ];
    }

    public function taughtClasses(): HasMany
    {
        return $this->hasMany(CourseClass::class, 'teacher_id');
    }

    public function teacherResources(): HasMany
    {
        return $this->hasMany(TeacherResource::class, 'teacher_id');
    }

    public function employeePayments(): HasMany
    {
        return $this->hasMany(EmployeePayment::class, 'employee_id');
    }

    public function employeePayment()
    {
        return $this->hasOne(EmployeePayment::class, 'employee_id')->latestOfMany();
    }

    public function calculateFinancials(): array
    {
        $classIds = $this->taughtClasses()->pluck('id');
        $query = AttendanceRecord::with('courseClass.course')
            ->whereIn('class_id', $classIds)
            ->where('status', 'present');

        if (\Illuminate\Support\Facades\Schema::hasTable('schedule_exceptions')) {
            $query->whereNotExists(function ($sub): void {
                $sub->selectRaw('1')
                    ->from('schedule_exceptions')
                    ->whereColumn('schedule_exceptions.class_id', 'attendance_records.class_id')
                    ->whereColumn('schedule_exceptions.date', 'attendance_records.date')
                    ->whereIn('schedule_exceptions.type', [
                        ScheduleException::TYPE_CANCELLED,
                        ScheduleException::TYPE_MOVED_OUT,
                    ]);
            });
        }

        $attendanceRecords = $query->get();

        $totalSessions = $attendanceRecords->count();
        $totalRevenue = 0;

        foreach ($attendanceRecords as $record) {
            $pricePerSession = $record->courseClass?->course?->price_per_session ?? 0;
            $totalRevenue += $pricePerSession;
        }

        $percentage = (int) ($this->commission_percentage ?? 50);
        $expectedSalary = (int) round(($totalRevenue * $percentage) / 100);
        $amountPaid = (int) $this->employeePayments()->sum('amount_paid');
        $remaining = max(0, $expectedSalary - $amountPaid);

        return [
            'total_sessions' => $totalSessions,
            'total_revenue' => $totalRevenue,
            'commission_percentage' => $percentage,
            'expected_salary' => $expectedSalary,
            'amount_paid' => $amountPaid,
            'remaining' => $remaining,
        ];
    }

    public function initials(): string
    {
        return \Illuminate\Support\Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => \Illuminate\Support\Str::substr($word, 0, 1))
            ->implode('');
    }
}
