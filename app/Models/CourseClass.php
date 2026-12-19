<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class CourseClass extends Model
{
    use HasFactory;

    public const ENROLLMENT_ACTIVE = 'active';

    public const ENROLLMENT_STOPPED = 'stopped';

    protected $table = 'classes';

    protected $fillable = ['name', 'course_id', 'teacher_id', 'capacity'];

    /**
     * Cache léger par requête du nombre de groupes partageant le même (teacher_id, course_id),
     * afin d'ajouter un numéro de distinction uniquement si nécessaire sans requêtes N+1.
     *
     * @var array<string, int>|null
     */
    private static ?array $siblingCountsCache = null;

    protected static function booted(): void
    {
        static::saved(static fn () => self::flushDisplayNameCache());
        static::deleted(static fn () => self::flushDisplayNameCache());
    }

    public static function flushDisplayNameCache(): void
    {
        self::$siblingCountsCache = null;
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'class_student', 'class_id', 'student_id')
            ->withTimestamps()
            ->withPivot(['id', 'enrolled_at', 'status', 'stopped_at'])
            ->orderByPivot('id', 'asc');
    }

    public function activeStudents(): BelongsToMany
    {
        return $this->students()->wherePivot('status', self::ENROLLMENT_ACTIVE);
    }

    public function stoppedStudents(): BelongsToMany
    {
        return $this->students()->wherePivot('status', self::ENROLLMENT_STOPPED);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'class_id');
    }

    public function scheduleExceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class, 'class_id');
    }

    public function teacherResources(): HasMany
    {
        return $this->hasMany(TeacherResource::class, 'class_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'class_id');
    }

    /**
     * Nom uniforme du groupe : « Professeur en premier », adapté à la langue active (FR / AR).
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->displayNameForLocale();
    }

    public function displayNameForLocale(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $isArabic = $locale === 'ar';

        $courseName = trim((string) ($this->course?->name ?? ''));
        if ($courseName === '') {
            $courseName = trim((string) ($this->name ?? '')) ?: (($isArabic ? 'فوج' : 'Groupe').' #'.$this->id);
        }

        $teacherFormatted = $this->formatTeacherLabel($locale);

        if ($teacherFormatted !== null) {
            $label = $teacherFormatted.' — '.$courseName;
        } else {
            $label = $courseName.' — '.($isArabic ? 'بدون أستاذ' : 'Sans prof');
        }

        if ($this->hasSiblingWithSameTeacherAndCourse()) {
            $suffix = $this->extractDisambiguationSuffix($courseName);
            $label .= ' ('.$suffix.')';
        }

        return $label;
    }

    public function getTeacherDisplayNameAttribute(): string
    {
        $locale = app()->getLocale();

        return $this->formatTeacherLabel($locale) ?? ($locale === 'ar' ? 'بدون أستاذ' : 'Sans prof');
    }

    public function formatTeacherLabel(?string $locale = null): ?string
    {
        $rawName = trim((string) ($this->teacher?->name ?? ''));
        if ($rawName === '') {
            return null;
        }

        $locale ??= app()->getLocale();
        $isArabic = $locale === 'ar';

        // Évite les doublons comme « Prof. Prof. Ahmed » ou « أ. Prof. Ahmed »
        $clean = trim((string) preg_replace('/^(?:prof\.?|pr\.?|أ\.|الأستاذة?)\s+/iu', '', $rawName));
        if ($clean === '') {
            $clean = $rawName;
        }

        return ($isArabic ? 'أ. ' : 'Prof. ').$clean;
    }

    /**
     * Résumé lisible des jours et horaires habituels du groupe (ex: « Samedi 08:00-10:00 »).
     */
    public function scheduleSummary(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $isArabic = $locale === 'ar';

        $days = $isArabic
            ? [
                'saturday' => 'السبت',
                'sunday' => 'الأحد',
                'monday' => 'الاثنين',
                'tuesday' => 'الثلاثاء',
                'wednesday' => 'الأربعاء',
                'thursday' => 'الخميس',
                'friday' => 'الجمعة',
            ]
            : [
                'saturday' => 'Samedi',
                'sunday' => 'Dimanche',
                'monday' => 'Lundi',
                'tuesday' => 'Mardi',
                'wednesday' => 'Mercredi',
                'thursday' => 'Jeudi',
                'friday' => 'Vendredi',
            ];

        $order = array_keys($days);
        $schedules = $this->relationLoaded('schedules')
            ? $this->schedules
            : $this->schedules()->with('room:id,name')->get();

        if ($schedules->isEmpty()) {
            return $isArabic ? 'بدون توقيت ثابت' : 'Aucun créneau fixe';
        }

        $formatted = $schedules
            ->sortBy(function (Schedule $slot) use ($order): string {
                $dayIndex = $slot->day_of_week ? array_search(strtolower((string) $slot->day_of_week), $order, true) : false;
                $time = $slot->start_time instanceof CarbonInterface
                    ? $slot->start_time->format('H:i')
                    : ($slot->start_time ? substr((string) $slot->start_time, 0, 5) : '99:99');

                return sprintf('%d_%s', $dayIndex === false ? 9 : $dayIndex, $time);
            })
            ->map(function (Schedule $slot) use ($days): string {
                $day = $slot->day_of_week
                    ? ($days[strtolower((string) $slot->day_of_week)] ?? ucfirst((string) $slot->day_of_week))
                    : '';
                $start = $slot->start_time instanceof CarbonInterface
                    ? $slot->start_time->format('H:i')
                    : ($slot->start_time ? substr((string) $slot->start_time, 0, 5) : '');
                $end = $slot->end_time instanceof CarbonInterface
                    ? $slot->end_time->format('H:i')
                    : ($slot->end_time ? substr((string) $slot->end_time, 0, 5) : '');

                $timePart = $start !== '' && $end !== '' ? "{$start}-{$end}" : ($start ?: $end);
                $room = $slot->relationLoaded('room') && $slot->room ? '('.$slot->room->name.')' : '';

                return trim(implode(' ', array_filter([$day, $timePart, $room])));
            })
            ->filter()
            ->implode(' • ');

        return $formatted !== '' ? $formatted : ($isArabic ? 'بدون توقيت ثابت' : 'Aucun créneau fixe');
    }

    /**
     * Pluralisation propre du nombre d'élèves (FR : « 1 élève » / « 2 élèves », AR : « تلميذ واحد » / « تلميذان » / « 3 تلاميذ »).
     */
    public static function formatStudentCount(int $count, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale === 'ar') {
            return match (true) {
                $count === 0 => '0 تلميذ',
                $count === 1 => 'تلميذ واحد',
                $count === 2 => 'تلميذان',
                $count >= 3 && $count <= 10 => "{$count} تلاميذ",
                default => "{$count} تلميذًا",
            };
        }

        return $count.' '.($count > 1 ? 'élèves' : 'élève');
    }

    private function hasSiblingWithSameTeacherAndCourse(): bool
    {
        if (self::$siblingCountsCache === null) {
            self::$siblingCountsCache = [];
            $rows = DB::table('classes')
                ->selectRaw('COALESCE(teacher_id, 0) as tid, COALESCE(course_id, 0) as cid, COUNT(*) as cnt')
                ->groupBy('teacher_id', 'course_id')
                ->get();

            foreach ($rows as $row) {
                self::$siblingCountsCache[$row->tid.'|'.$row->cid] = (int) $row->cnt;
            }
        }

        $key = ((int) ($this->teacher_id ?? 0)).'|'.((int) ($this->course_id ?? 0));

        return (self::$siblingCountsCache[$key] ?? 0) > 1;
    }

    private function extractDisambiguationSuffix(string $courseName): string
    {
        $rawName = trim((string) ($this->name ?? ''));
        if ($rawName !== '' && str_starts_with(mb_strtolower($rawName), mb_strtolower($courseName))) {
            $rest = trim(mb_substr($rawName, mb_strlen($courseName)));
            $rest = trim($rest, " -–—#()");
            if ($rest !== '' && mb_strlen($rest) <= 12) {
                return ctype_digit($rest) ? '#'.$rest : $rest;
            }
        }

        return '#'.$this->id;
    }
}
