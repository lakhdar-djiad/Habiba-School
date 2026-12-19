<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'date_of_birth',
        'requested_course_id',
        'sessions_left',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function enrolledClasses(): BelongsToMany
    {
        return $this->belongsToMany(CourseClass::class, 'class_student', 'student_id', 'class_id')
            ->withTimestamps()
            ->withPivot(['id', 'enrolled_at', 'status', 'stopped_at'])
            ->orderByPivot('id', 'asc');
    }

    public function activeEnrolledClasses(): BelongsToMany
    {
        return $this->enrolledClasses()->wherePivot('status', CourseClass::ENROLLMENT_ACTIVE);
    }

    public function requestedCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'requested_course_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'student_id');
    }

    public function studentCards(): HasMany
    {
        return $this->hasMany(StudentCard::class, 'student_id');
    }

    public function tuitionPaymentsAsStudent(): HasMany
    {
        return $this->hasMany(TuitionPayment::class, 'student_id');
    }

    public function studentTuition(): HasOne
    {
        return $this->hasOne(StudentTuition::class, 'student_id');
    }

    public function scholarshipActivationsAsStudent(): HasMany
    {
        return $this->hasMany(ScholarshipActivation::class, 'student_id');
    }

    public function latestStudentCard(): ?StudentCard
    {
        return $this->studentCards()->latest('valid_to')->first();
    }

    public function currentStudentCard(): ?StudentCard
    {
        return $this->studentCards()
            ->where('status', 'active')
            ->whereDate('valid_from', '<=', now())
            ->whereDate('valid_to', '>=', now())
            ->latest('valid_to')
            ->first();
    }

    public function calculateStudentFinancials(): array
    {
        return app(\App\Support\AttendanceScheduleService::class)->getStudentFinancials($this);
    }

    public function getStudentAgeAttribute(): ?int
    {
        if (! $this->date_of_birth) {
            return null;
        }

        return Carbon::parse($this->date_of_birth)->age;
    }
}
