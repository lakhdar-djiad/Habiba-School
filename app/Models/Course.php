<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'price', 'price_per_session', 'description'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'price_per_session' => 'integer',
        ];
    }

    public function getPricePerSessionAttribute(): int
    {
        return (int) ($this->attributes['price_per_session'] ?? $this->attributes['price'] ?? 0);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('price', '>', 0);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(CourseClass::class);
    }

    public function studentTuitions(): HasMany
    {
        return $this->hasMany(StudentTuition::class);
    }

    /**
     * Élèves ayant choisi ce cours comme « cours demandé » (students.requested_course_id).
     */
    public function requestingStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'requested_course_id');
    }
}
