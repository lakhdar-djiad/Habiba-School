<?php

namespace App\Support;

use App\Models\AttendanceRecord;
use App\Models\CourseClass;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Student;
use App\Models\TuitionPayment;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Source de vérité unique pour :
 *  - Les séances réelles d'un groupe (emploi du temps fixe + exceptions ponctuelles).
 *  - Les groupes ayant cours à une date donnée.
 *  - La couverture des séances par les paiements réels et le solde exact des élèves.
 *  - Le pointage atomique (+/-) et la gestion des séances exceptionnelles (ajout, déplacement, annulation).
 */
class AttendanceScheduleService
{
    private ?bool $hasExceptionsTable = null;

    private const MONTH_NAMES_FR = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];

    private const MONTH_NAMES_AR = [
        1 => 'جانفي', 2 => 'فيفري', 3 => 'مارس', 4 => 'أفريل',
        5 => 'ماي', 6 => 'جوان', 7 => 'جويلية', 8 => 'أوت',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];

    private const DAY_SHORT_FR = [
        'saturday' => 'Sam', 'sunday' => 'Dim', 'monday' => 'Lun',
        'tuesday' => 'Mar', 'wednesday' => 'Mer', 'thursday' => 'Jeu', 'friday' => 'Ven',
    ];

    private const DAY_SHORT_AR = [
        'saturday' => 'سبت', 'sunday' => 'أحد', 'monday' => 'إثن',
        'tuesday' => 'ثلا', 'wednesday' => 'أرب', 'thursday' => 'خمي', 'friday' => 'جمع',
    ];

    private const DAY_FULL_FR = [
        'saturday' => 'Samedi', 'sunday' => 'Dimanche', 'monday' => 'Lundi',
        'tuesday' => 'Mardi', 'wednesday' => 'Mercredi', 'thursday' => 'Jeudi', 'friday' => 'Vendredi',
    ];

    private const DAY_FULL_AR = [
        'saturday' => 'السبت', 'sunday' => 'الأحد', 'monday' => 'الاثنين',
        'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس', 'friday' => 'الجمعة',
    ];

    public function hasExceptionsTable(): bool
    {
        return $this->hasExceptionsTable ??= Schema::hasTable('schedule_exceptions');
    }

    public function formatLocalizedDate(CarbonInterface $date, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $dayKey = strtolower($date->englishDayOfWeek);
        $dayName = ($locale === 'ar' ? self::DAY_FULL_AR : self::DAY_FULL_FR)[$dayKey] ?? $date->format('l');
        $monthName = ($locale === 'ar' ? self::MONTH_NAMES_AR : self::MONTH_NAMES_FR)[$date->month] ?? $date->format('F');

        return "{$dayName} {$date->format('d')} {$monthName} {$date->format('Y')}";
    }

    public function formatLocalizedMonth(CarbonInterface $date, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $monthName = ($locale === 'ar' ? self::MONTH_NAMES_AR : self::MONTH_NAMES_FR)[$date->month] ?? $date->format('F');

        return "{$monthName} {$date->format('Y')}";
    }

    /**
     * Détermine le statut exact d'un groupe à une date donnée en croisant
     * son emploi du temps fixe (`schedules`) et ses exceptions (`schedule_exceptions`).
     *
     * @param  Collection<int, ScheduleException>|null  $dateExceptions
     * @return array<string, mixed>
     */
    public function resolveGroupSessionForDate(
        CourseClass $class,
        CarbonInterface $date,
        ?Collection $dateExceptions = null
    ): array {
        $dateStr = $date->toDateString();
        $dayOfWeek = strtolower($date->englishDayOfWeek);
        $isFuture = $date->copy()->startOfDay()->gt(now()->startOfDay());

        $schedules = $class->relationLoaded('schedules')
            ? $class->schedules
            : $class->schedules()->with('room:id,name')->get();

        $daySchedules = $schedules
            ->filter(fn (Schedule $slot): bool => $slot->day_of_week !== null && strtolower((string) $slot->day_of_week) === $dayOfWeek)
            ->sortBy(fn (Schedule $slot): string => $this->formatTime($slot->start_time) ?? '')
            ->values();

        if ($dateExceptions === null) {
            $dateExceptions = $this->hasExceptionsTable()
                ? ScheduleException::query()
                    ->with(['room:id,name', 'linkedException:id,date,type'])
                    ->where('class_id', $class->id)
                    ->whereDate('date', $dateStr)
                    ->get()
                : collect();
        } else {
            $dateExceptions = $dateExceptions
                ->filter(fn (ScheduleException $ex): bool => (int) $ex->class_id === (int) $class->id && $ex->date?->toDateString() === $dateStr)
                ->values();
        }

        $movedIn = $dateExceptions->firstWhere('type', ScheduleException::TYPE_MOVED_IN);
        $extra = $dateExceptions->firstWhere('type', ScheduleException::TYPE_EXTRA);
        $movedOut = $dateExceptions->firstWhere('type', ScheduleException::TYPE_MOVED_OUT);
        $cancelled = $dateExceptions->firstWhere('type', ScheduleException::TYPE_CANCELLED);

        $firstSlot = $daySchedules->first();
        $defaultStart = $firstSlot ? $this->formatTime($firstSlot->start_time) : null;
        $defaultEnd = $firstSlot ? $this->formatTime($firstSlot->end_time) : null;
        $defaultRoomId = $firstSlot?->room_id;
        $defaultRoomName = $firstSlot?->room?->name;

        // 1. Séance ajoutée ou déplacée vers cette date (prioritaire si active)
        if ($movedIn !== null) {
            return $this->sessionPayload(
                date: $date,
                status: ScheduleException::TYPE_MOVED_IN,
                isActive: true,
                isFuture: $isFuture,
                startTime: $this->formatTime($movedIn->start_time) ?? $defaultStart,
                endTime: $this->formatTime($movedIn->end_time) ?? $defaultEnd,
                roomId: $movedIn->room_id ?? $defaultRoomId,
                roomName: $movedIn->room?->name ?? $defaultRoomName,
                exception: $movedIn,
                originalDate: $movedIn->original_date?->toDateString() ?? $movedIn->linkedException?->date?->toDateString(),
            );
        }

        if ($extra !== null) {
            return $this->sessionPayload(
                date: $date,
                status: ScheduleException::TYPE_EXTRA,
                isActive: true,
                isFuture: $isFuture,
                startTime: $this->formatTime($extra->start_time) ?? $defaultStart,
                endTime: $this->formatTime($extra->end_time) ?? $defaultEnd,
                roomId: $extra->room_id ?? $defaultRoomId,
                roomName: $extra->room?->name ?? $defaultRoomName,
                exception: $extra,
            );
        }

        // 2. Séance fixe annulée ou déplacée vers une autre date
        if ($movedOut !== null) {
            return $this->sessionPayload(
                date: $date,
                status: ScheduleException::TYPE_MOVED_OUT,
                isActive: false,
                isFuture: $isFuture,
                startTime: $defaultStart,
                endTime: $defaultEnd,
                roomId: $defaultRoomId,
                roomName: $defaultRoomName,
                exception: $movedOut,
                targetDate: $movedOut->linkedException?->date?->toDateString() ?? $movedOut->original_date?->toDateString(),
            );
        }

        if ($cancelled !== null) {
            return $this->sessionPayload(
                date: $date,
                status: ScheduleException::TYPE_CANCELLED,
                isActive: false,
                isFuture: $isFuture,
                startTime: $defaultStart,
                endTime: $defaultEnd,
                roomId: $defaultRoomId,
                roomName: $defaultRoomName,
                exception: $cancelled,
            );
        }

        // 3. Séance régulière prévue dans l'emploi du temps fixe
        if ($daySchedules->isNotEmpty()) {
            return $this->sessionPayload(
                date: $date,
                status: 'regular',
                isActive: true,
                isFuture: $isFuture,
                startTime: $defaultStart,
                endTime: $defaultEnd,
                roomId: $defaultRoomId,
                roomName: $defaultRoomName,
            );
        }

        // 4. Aucune séance prévue ce jour
        return $this->sessionPayload(
            date: $date,
            status: 'none',
            isActive: false,
            isFuture: $isFuture,
        );
    }

    /**
     * Retourne les groupes ayant cours à une date donnée (actifs) ainsi que les exceptions
     * annulées/déplacées sur cette date (pour information et annulation en un clic).
     *
     * @param  Collection<int, CourseClass>|null  $allClasses
     * @return array{active_groups: array<int, array<string, mixed>>, inactive_exceptions: array<int, array<string, mixed>>}
     */
    public function getGroupsForDate(CarbonInterface $date, ?Collection $allClasses = null): array
    {
        $dateStr = $date->toDateString();

        $classes = $allClasses ?? CourseClass::query()
            ->with(['course:id,name,code,price,price_per_session', 'teacher:id,name', 'schedules.room:id,name'])
            ->withCount(['activeStudents', 'stoppedStudents'])
            ->get();

        $dateExceptions = $this->hasExceptionsTable()
            ? ScheduleException::query()
                ->with(['room:id,name', 'linkedException:id,date,type'])
                ->whereDate('date', $dateStr)
                ->get()
            : collect();

        $statusCounts = DB::table('attendance_records')
            ->join('class_student', function ($join): void {
                $join->on('class_student.class_id', '=', 'attendance_records.class_id')
                    ->on('class_student.student_id', '=', 'attendance_records.student_id');
            })
            ->whereDate('attendance_records.date', $dateStr)
            ->where('class_student.status', CourseClass::ENROLLMENT_ACTIVE)
            ->selectRaw('attendance_records.class_id, attendance_records.status, COUNT(*) as cnt')
            ->groupBy('attendance_records.class_id', 'attendance_records.status')
            ->get();

        $presentCountsByClass = [];
        $absentCountsByClass = [];
        foreach ($statusCounts as $row) {
            if ($row->status === 'present') {
                $presentCountsByClass[(int) $row->class_id] = (int) $row->cnt;
            } elseif ($row->status === 'absent') {
                $absentCountsByClass[(int) $row->class_id] = (int) $row->cnt;
            }
        }

        $activeGroups = [];
        $inactiveExceptions = [];

        foreach ($classes as $class) {
            $session = $this->resolveGroupSessionForDate($class, $date, $dateExceptions);
            $activeStudentsCount = isset($class->active_students_count)
                ? (int) $class->active_students_count
                : $class->activeStudents()->count();
            $stoppedStudentsCount = isset($class->stopped_students_count)
                ? (int) $class->stopped_students_count
                : $class->stoppedStudents()->count();

            $presentCount = (int) ($presentCountsByClass[$class->id] ?? 0);
            $absentCount = (int) ($absentCountsByClass[$class->id] ?? 0);
            $unmarkedCount = max(0, $activeStudentsCount - $presentCount - $absentCount);

            $entry = [
                'id' => $class->id,
                'display_name' => $class->display_name,
                'teacher_name' => $class->teacher_display_name,
                'course_name' => $class->course?->name ?? '',
                'students_count' => $activeStudentsCount,
                'stopped_students_count' => $stoppedStudentsCount,
                'students_count_label' => CourseClass::formatStudentCount($activeStudentsCount),
                'schedule_summary' => $class->scheduleSummary(),
                'session' => $session,
                'present_count' => $presentCount,
                'absent_count' => $absentCount,
                'unmarked_count' => $unmarkedCount,
            ];

            if ($session['is_active']) {
                $activeGroups[] = $entry;
            } elseif ($session['is_inactive_exception']) {
                $inactiveExceptions[] = $entry;
            }
        }

        usort($activeGroups, static function (array $a, array $b): int {
            $timeCmp = strcmp((string) ($a['session']['start_time'] ?? '99:99'), (string) ($b['session']['start_time'] ?? '99:99'));

            return $timeCmp !== 0 ? $timeCmp : strcmp((string) $a['display_name'], (string) $b['display_name']);
        });

        usort($inactiveExceptions, static fn (array $a, array $b): int => strcmp((string) $a['display_name'], (string) $b['display_name']));

        return [
            'active_groups' => $activeGroups,
            'inactive_exceptions' => $inactiveExceptions,
        ];
    }

    public function hasFixedSchedule(CourseClass $class): bool
    {
        $schedules = $class->relationLoaded('schedules')
            ? $class->schedules
            : $class->schedules()->get(['id', 'class_id', 'day_of_week']);

        return $schedules->contains(fn (Schedule $s): bool => $s->day_of_week !== null && trim((string) $s->day_of_week) !== '');
    }

    /**
     * Génère la liste chronologique exacte des séances d'un groupe sur une période [start, end]
     * (emploi du temps fixe + exceptions extra/moved_in/cancelled/moved_out).
     * Pour un groupe SANS horaire fixe, génère 4 colonnes par défaut par mois (Sem 1/MM..Sem 4/MM)
     * plus les séances ajoutées (extra) et les dates déjà pointées en base.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getGroupSessionsForRange(CourseClass $class, CarbonInterface $start, CarbonInterface $end): array
    {
        $startDay = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        $schedules = $class->relationLoaded('schedules')
            ? $class->schedules
            : $class->schedules()->with('room:id,name')->get();

        $scheduledWeekdays = $schedules
            ->pluck('day_of_week')
            ->filter(fn ($d): bool => $d !== null && trim((string) $d) !== '')
            ->map(fn ($d): string => strtolower(trim((string) $d)))
            ->unique()
            ->values()
            ->all();

        $exceptions = $this->hasExceptionsTable()
            ? ScheduleException::query()
                ->with(['room:id,name', 'linkedException:id,date,type'])
                ->where('class_id', $class->id)
                ->whereDate('date', '>=', $startDay->toDateString())
                ->whereDate('date', '<=', $endDay->toDateString())
                ->get()
            : collect();

        $exceptionDates = $exceptions
            ->map(fn (ScheduleException $ex): string => $ex->date->toDateString())
            ->unique()
            ->flip();

        // Cas 1 : Groupe SANS horaire hebdomadaire fixe → 4 séances hebdomadaires par défaut/mois (01, 08, 15, 22)
        // + exceptions ajoutées (ex: 5e séance le 29) + dates historiques déjà pointées dans attendance_records.
        if ($scheduledWeekdays === []) {
            return $this->buildUnscheduledSessionsForRange($class, $startDay, $endDay, $exceptions);
        }

        $sessions = [];
        $cursor = Carbon::instance($startDay);

        while ($cursor->lte($endDay)) {
            $dateStr = $cursor->toDateString();
            $dayOfWeek = strtolower($cursor->englishDayOfWeek);

            if (in_array($dayOfWeek, $scheduledWeekdays, true) || $exceptionDates->has($dateStr)) {
                $session = $this->resolveGroupSessionForDate($class, $cursor, $exceptions);
                if ($session['status'] !== 'none') {
                    $sessions[] = $session;
                }
            }

            $cursor->addDay();
        }

        return $sessions;
    }

    /**
     * @param  Collection<int, ScheduleException>  $exceptions
     * @return array<int, array<string, mixed>>
     */
    private function buildUnscheduledSessionsForRange(
        CourseClass $class,
        CarbonInterface $startDay,
        CarbonInterface $endDay,
        Collection $exceptions
    ): array {
        $locale = app()->getLocale();
        $isAr = $locale === 'ar';
        $currentMonthKey = now()->format('Y-m');
        $defaultWeekDays = [1 => 1, 2 => 8, 3 => 15, 4 => 22];

        // Inclut aussi toute date déjà pointée en base dans la fenêtre (données réelles importées)
        $recordedDates = AttendanceRecord::query()
            ->where('class_id', $class->id)
            ->whereDate('date', '>=', $startDay->toDateString())
            ->whereDate('date', '<=', $endDay->toDateString())
            ->distinct()
            ->pluck('date')
            ->map(fn ($d): string => Carbon::parse($d)->toDateString())
            ->flip();

        $sessionsByDate = [];
        $monthCursor = Carbon::instance($startDay)->startOfMonth();

        while ($monthCursor->lte($endDay)) {
            $mKey = $monthCursor->format('Y-m');
            $mNum = $monthCursor->format('m');
            $isFutureMonth = $mKey > $currentMonthKey;

            foreach ($defaultWeekDays as $weekIdx => $dayOfMonth) {
                $slotDate = $monthCursor->copy()->day($dayOfMonth)->startOfDay();
                if ($slotDate->lt($startDay) || $slotDate->gt($endDay)) {
                    continue;
                }

                $dateStr = $slotDate->toDateString();
                $resolved = $this->resolveGroupSessionForDate($class, $slotDate, $exceptions);
                $label = $isAr ? "أسبوع {$weekIdx}/{$mNum}" : "Sem {$weekIdx}/{$mNum}";

                if ($resolved['status'] === 'none') {
                    $resolved = $this->sessionPayload(
                        date: $slotDate,
                        status: 'regular',
                        isActive: true,
                        isFuture: $isFutureMonth,
                    );
                } else {
                    $resolved['is_future'] = $isFutureMonth;
                    $resolved['can_mark_attendance'] = $resolved['is_active'] && ! $isFutureMonth;
                }

                $resolved['short_date'] = $label;
                $resolved['day_short'] = $isAr ? "ح{$weekIdx}" : "S{$weekIdx}";
                $resolved['is_unscheduled_default'] = true;
                $sessionsByDate[$dateStr] = $resolved;
            }

            $monthCursor->addMonth();
        }

        // Ajoute les exceptions (ex: 5e séance ajoutée) sur d'autres dates du mois
        foreach ($exceptions as $ex) {
            $dateStr = $ex->date->toDateString();
            if (isset($sessionsByDate[$dateStr])) {
                continue;
            }
            $slotDate = Carbon::parse($dateStr)->startOfDay();
            $isFutureMonth = $slotDate->format('Y-m') > $currentMonthKey;
            $resolved = $this->resolveGroupSessionForDate($class, $slotDate, $exceptions);
            if ($resolved['status'] !== 'none') {
                $resolved['is_future'] = $isFutureMonth;
                $resolved['can_mark_attendance'] = $resolved['is_active'] && ! $isFutureMonth;
                $sessionsByDate[$dateStr] = $resolved;
            }
        }

        // Ajoute les dates historiques déjà pointées sur d'autres jours du mois (préserve 100 % des données réelles)
        foreach ($recordedDates->keys() as $dateStr) {
            if (isset($sessionsByDate[$dateStr])) {
                continue;
            }
            $slotDate = Carbon::parse((string) $dateStr)->startOfDay();
            $isFutureMonth = $slotDate->format('Y-m') > $currentMonthKey;
            $sessionsByDate[$dateStr] = $this->sessionPayload(
                date: $slotDate,
                status: 'regular',
                isActive: true,
                isFuture: $isFutureMonth,
            );
        }

        ksort($sessionsByDate);

        return array_values($sessionsByDate);
    }

    /**
     * Retourne les dates de séances récentes d'un groupe pouvant être déplacées (pour la modale « Déplacer une séance »).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMovableDatesForGroup(CourseClass $class, CarbonInterface $centerDate): array
    {
        $start = $centerDate->copy()->subDays(14)->startOfDay();
        $end = $centerDate->copy()->addDays(21)->startOfDay();

        $presentCounts = AttendanceRecord::query()
            ->selectRaw('date, COUNT(*) as cnt')
            ->where('class_id', $class->id)
            ->where('status', 'present')
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->groupBy('date')
            ->get()
            ->mapWithKeys(fn ($row): array => [Carbon::parse($row->date)->toDateString() => (int) $row->cnt]);

        return collect($this->getGroupSessionsForRange($class, $start, $end))
            ->filter(fn (array $s): bool => $s['status'] === 'regular')
            ->map(function (array $s) use ($presentCounts): array {
                $s['present_count'] = (int) ($presentCounts[$s['date']] ?? 0);
                $s['label'] = $this->formatLocalizedDate(Carbon::parse($s['date'])).($s['start_time'] ? " ({$s['start_time']}-{$s['end_time']})" : '');

                return $s;
            })
            ->values()
            ->all();
    }

    /**
     * Source de vérité unique pour le calcul financier global d'un élève.
     * Exclut automatiquement toute séance sur une date annulée ou déplacée (`cancelled` / `moved_out`).
     *
     * @return array{
     *     attended_sessions: int,
     *     paid_sessions: int,
     *     unpaid_sessions: int,
     *     total_due_amount: int,
     *     total_paid_amount: int,
     *     remaining_due_amount: int,
     *     advance_amount: int
     * }
     */
    public function getStudentFinancials(Student $student): array
    {
        $query = $student->attendanceRecords()
            ->with('courseClass.course')
            ->where('status', 'present');

        if ($this->hasExceptionsTable()) {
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

        $attendedSessions = $attendanceRecords->count();
        $totalDueAmount = 0;

        foreach ($attendanceRecords as $record) {
            $sessionPrice = (int) ($record->courseClass?->course?->price_per_session ?: $record->courseClass?->course?->price ?: 0);
            $totalDueAmount += $sessionPrice;
        }

        $paidSessions = (int) $student->tuitionPaymentsAsStudent()->sum('sessions_purchased');
        $totalPaidAmount = (int) $student->tuitionPaymentsAsStudent()->sum('amount');
        $unpaidSessions = max(0, $attendedSessions - $paidSessions);
        $remainingDueAmount = max(0, $totalDueAmount - $totalPaidAmount);
        $advanceAmount = max(0, $totalPaidAmount - $totalDueAmount);

        return [
            'attended_sessions' => $attendedSessions,
            'paid_sessions' => $paidSessions,
            'unpaid_sessions' => $unpaidSessions,
            'total_due_amount' => $totalDueAmount,
            'total_paid_amount' => $totalPaidAmount,
            'remaining_due_amount' => $remainingDueAmount,
            'advance_amount' => $advanceAmount,
        ];
    }

    /**
     * Calcul financier groupé pour une liste d'élèves en 2 requêtes SQL agrégées (zéro N+1 sur 500+ élèves).
     *
     * @param  array<int, int>|Collection<int, int>  $studentIds
     * @return array<int, array{
     *     attended_sessions: int,
     *     paid_sessions: int,
     *     unpaid_sessions: int,
     *     total_due_amount: int,
     *     total_paid_amount: int,
     *     remaining_due_amount: int,
     *     advance_amount: int
     * }>
     */
    public function getFinancialsForStudents(array|Collection $studentIds): array
    {
        $ids = collect($studentIds)->map(fn ($id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            return [];
        }

        $attendanceQuery = DB::table('attendance_records')
            ->join('classes', 'classes.id', '=', 'attendance_records.class_id')
            ->leftJoin('courses', 'courses.id', '=', 'classes.course_id')
            ->whereIn('attendance_records.student_id', $ids)
            ->where('attendance_records.status', 'present');

        if ($this->hasExceptionsTable()) {
            $attendanceQuery->whereNotExists(function ($sub): void {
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

        $attendanceStats = $attendanceQuery
            ->selectRaw('attendance_records.student_id, COUNT(*) as attended_sessions, COALESCE(SUM(COALESCE(NULLIF(courses.price_per_session, 0), courses.price, 0)), 0) as total_due_amount')
            ->groupBy('attendance_records.student_id')
            ->get()
            ->keyBy('student_id');

        $paymentStats = DB::table('tuition_payments')
            ->whereIn('student_id', $ids)
            ->selectRaw('student_id, COALESCE(SUM(sessions_purchased), 0) as paid_sessions, COALESCE(SUM(amount), 0) as total_paid_amount, MAX(id) as latest_payment_id')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        $result = [];
        foreach ($ids as $sid) {
            $att = $attendanceStats->get($sid);
            $pay = $paymentStats->get($sid);

            $attended = (int) ($att->attended_sessions ?? 0);
            $due = (int) ($att->total_due_amount ?? 0);
            $paidSessions = (int) ($pay->paid_sessions ?? 0);
            $paidAmount = (int) ($pay->total_paid_amount ?? 0);
            $latestPaymentId = ($pay && $pay->latest_payment_id) ? (int) $pay->latest_payment_id : null;

            $result[$sid] = [
                'attended_sessions' => $attended,
                'paid_sessions' => $paidSessions,
                'unpaid_sessions' => max(0, $attended - $paidSessions),
                'total_due_amount' => $due,
                'total_paid_amount' => $paidAmount,
                'remaining_due_amount' => max(0, $due - $paidAmount),
                'advance_amount' => max(0, $paidAmount - $due),
                'latest_payment_id' => $latestPaymentId,
            ];
        }

        return $result;
    }

    /**
     * Synthèse globale des créances et avances sur TOUS les élèves en 2 requêtes SQL agrégées (Comptabilité).
     *
     * @return array{creances_cours: int, avances_tresorerie: int}
     */
    public function getGlobalStudentBalancesSummary(): array
    {
        $attendanceQuery = DB::table('attendance_records')
            ->join('classes', 'classes.id', '=', 'attendance_records.class_id')
            ->leftJoin('courses', 'courses.id', '=', 'classes.course_id')
            ->where('attendance_records.status', 'present');

        if ($this->hasExceptionsTable()) {
            $attendanceQuery->whereNotExists(function ($sub): void {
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

        $dueByStudent = $attendanceQuery
            ->selectRaw('attendance_records.student_id, COALESCE(SUM(COALESCE(NULLIF(courses.price_per_session, 0), courses.price, 0)), 0) as total_due')
            ->groupBy('attendance_records.student_id')
            ->pluck('total_due', 'student_id');

        $paidByStudent = DB::table('tuition_payments')
            ->selectRaw('student_id, COALESCE(SUM(amount), 0) as total_paid')
            ->groupBy('student_id')
            ->pluck('total_paid', 'student_id');

        $allStudentIds = $dueByStudent->keys()->merge($paidByStudent->keys())->unique();
        $creances = 0;
        $avances = 0;

        foreach ($allStudentIds as $sid) {
            $due = (int) ($dueByStudent[$sid] ?? 0);
            $paid = (int) ($paidByStudent[$sid] ?? 0);
            if ($due > $paid) {
                $creances += ($due - $paid);
            } elseif ($paid > $due) {
                $avances += ($paid - $due);
            }
        }

        return [
            'creances_cours' => $creances,
            'avances_tresorerie' => $avances,
        ];
    }

    /**
     * Détermine exactement quelles séances (`Y-m-d`) d'un élève dans un groupe sont couvertes
     * par des paiements réels (allocation chronologique FIFO par packs/séances payées,
     * même à cheval sur plusieurs mois).
     *
     * @param  Collection<int, AttendanceRecord>|null  $allPresentRecordsForStudent
     * @param  Collection<int, TuitionPayment>|null  $allPaymentsForStudent
     * @param  array<string, bool>|null  $inactiveExceptionKeys  Map "class_id|Y-m-d" => true
     * @return array{
     *     paid_dates: array<string, bool>,
     *     unpaid_dates: array<string, bool>,
     *     paid_sessions_count: int,
     *     attended_sessions_count: int,
     *     unpaid_sessions_count: int
     * }
     */
    public function getStudentPaidDatesForClass(
        Student $student,
        CourseClass $class,
        ?Collection $allPresentRecordsForStudent = null,
        ?Collection $allPaymentsForStudent = null,
        ?array $inactiveExceptionKeys = null
    ): array {
        $sessionPrice = (int) ($class->course?->price_per_session ?: $class->course?->price ?: 0);

        $payments = $allPaymentsForStudent ?? $student->tuitionPaymentsAsStudent()
            ->orderBy('paid_on')
            ->orderBy('id')
            ->get();

        $presentRecords = $allPresentRecordsForStudent ?? $student->attendanceRecords()
            ->with('courseClass.course')
            ->where('status', 'present')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        if ($inactiveExceptionKeys === null && $this->hasExceptionsTable()) {
            $classIds = $presentRecords->pluck('class_id')->unique()->values();
            $inactiveExceptionKeys = [];
            if ($classIds->isNotEmpty()) {
                ScheduleException::query()
                    ->whereIn('class_id', $classIds)
                    ->whereIn('type', [ScheduleException::TYPE_CANCELLED, ScheduleException::TYPE_MOVED_OUT])
                    ->get(['class_id', 'date'])
                    ->each(function (ScheduleException $ex) use (&$inactiveExceptionKeys): void {
                        $inactiveExceptionKeys[$ex->class_id.'|'.$ex->date->toDateString()] = true;
                    });
            }
        }
        $inactiveExceptionKeys ??= [];

        // Filtre les présences valides (hors séances annulées/déplacées)
        $validPresent = $presentRecords->filter(
            fn (AttendanceRecord $r): bool => ! isset($inactiveExceptionKeys[$r->class_id.'|'.$r->date->toDateString()])
        )->values();

        // 1. Calcul du nombre de séances couvertes spécifiquement pour ce groupe
        $classPayments = $payments->filter(fn (TuitionPayment $p): bool => (int) ($p->class_id ?? 0) === (int) $class->id);
        $classCoveredSessions = $this->countCoveredSessionsFromPayments($classPayments, $sessionPrice);

        // 2. Paiements globaux sans groupe assigné (`class_id IS NULL`) répartis chronologiquement (FIFO)
        $globalPayments = $payments->filter(fn (TuitionPayment $p): bool => $p->class_id === null);
        $globalCoveredSessions = $this->countCoveredSessionsFromPayments($globalPayments, $sessionPrice);

        // Détermine quelles présences dans les autres groupes consomment d'abord leurs paiements dédiés,
        // puis le reliquat consomme le pool global dans l'ordre chronologique.
        $paidByRecordId = [];

        if ($globalCoveredSessions > 0) {
            // D'abord allouer les paiements dédiés de chaque groupe
            $paymentsByClass = $payments
                ->filter(fn (TuitionPayment $p): bool => $p->class_id !== null)
                ->groupBy('class_id');

            $classSpecificRemaining = [];
            foreach ($paymentsByClass as $cid => $cPays) {
                $sampleRec = $validPresent->firstWhere('class_id', (int) $cid);
                $cPrice = (int) ($sampleRec?->courseClass?->course?->price_per_session ?: $sampleRec?->courseClass?->course?->price ?: $sessionPrice);
                $classSpecificRemaining[(int) $cid] = $this->countCoveredSessionsFromPayments($cPays, $cPrice);
            }

            // Passe 1 : paiements dédiés par groupe
            foreach ($validPresent as $rec) {
                $cid = (int) $rec->class_id;
                if (($classSpecificRemaining[$cid] ?? 0) > 0) {
                    $paidByRecordId[$rec->id] = true;
                    $classSpecificRemaining[$cid]--;
                }
            }

            // Passe 2 : pool global sur les présences non encore couvertes, en ordre chronologique
            $globalLeft = $globalCoveredSessions;
            foreach ($validPresent as $rec) {
                if ($globalLeft <= 0) {
                    break;
                }
                if (! isset($paidByRecordId[$rec->id])) {
                    $paidByRecordId[$rec->id] = true;
                    $globalLeft--;
                }
            }
        } else {
            // Cas le plus courant : uniquement des paiements affectés par groupe
            $classPresent = $validPresent
                ->filter(fn (AttendanceRecord $r): bool => (int) $r->class_id === (int) $class->id)
                ->values();

            $remaining = $classCoveredSessions;
            foreach ($classPresent as $rec) {
                if ($remaining <= 0) {
                    break;
                }
                $paidByRecordId[$rec->id] = true;
                $remaining--;
            }
        }

        $paidDates = [];
        $unpaidDates = [];
        $classPresentRecords = $validPresent
            ->filter(fn (AttendanceRecord $r): bool => (int) $r->class_id === (int) $class->id)
            ->values();

        foreach ($classPresentRecords as $rec) {
            $dateStr = $rec->date->toDateString();
            if (isset($paidByRecordId[$rec->id])) {
                $paidDates[$dateStr] = true;
            } else {
                $unpaidDates[$dateStr] = true;
            }
        }

        return [
            'paid_dates' => $paidDates,
            'unpaid_dates' => $unpaidDates,
            'paid_sessions_count' => count($paidDates),
            'attended_sessions_count' => $classPresentRecords->count(),
            'unpaid_sessions_count' => count($unpaidDates),
        ];
    }

    /**
     * Construit le tableau multi-mois épuré inspiré du registre papier (Mois + Dates + `+`/`-` + Coloration payée).
     *
     * @return array<string, mixed>
     */
    public function buildMonthlyGridData(
        CourseClass $class,
        CarbonInterface $referenceDate,
        int $monthsCount = 3,
        ?string $endMonth = null
    ): array {
        $monthsCount = max(1, min(6, $monthsCount));
        $locale = app()->getLocale();

        $endCarbon = $endMonth !== null && preg_match('/^\d{4}-\d{2}$/', $endMonth)
            ? Carbon::createFromFormat('Y-m', $endMonth)->endOfMonth()
            : $referenceDate->copy()->endOfMonth();

        $startCarbon = $endCarbon->copy()->startOfMonth()->subMonths($monthsCount - 1)->startOfMonth();

        $class->loadMissing(['course:id,name,code,price,price_per_session', 'teacher:id,name', 'schedules.room:id,name']);

        $sessions = $this->getGroupSessionsForRange($class, $startCarbon, $endCarbon);

        // Regroupement par mois (même si un mois n'a aucune séance, on peut n'afficher que les mois contenant des séances ou tous les mois de la fenêtre)
        $months = [];
        $monthCursor = Carbon::instance($startCarbon)->startOfMonth();
        while ($monthCursor->lte($endCarbon)) {
            $mKey = $monthCursor->format('Y-m');
            $months[$mKey] = [
                'key' => $mKey,
                'label' => $this->formatLocalizedMonth($monthCursor, $locale),
                'columns' => [],
            ];
            $monthCursor->addMonth();
        }

        foreach ($sessions as $session) {
            $mKey = substr($session['date'], 0, 7);
            if (isset($months[$mKey])) {
                $months[$mKey]['columns'][] = $session;
            }
        }

        // Ordre chronologique strict d'inscription dans ce groupe (class_student.id ASC),
        // actifs en haut puis arrêtés regroupés en bas en conservant leur ordre d'inscription.
        $allEnrolled = $class->students()->get();

        $activeStudents = $allEnrolled
            ->filter(fn (Student $s): bool => ($s->pivot?->status ?? CourseClass::ENROLLMENT_ACTIVE) !== CourseClass::ENROLLMENT_STOPPED)
            ->values();
        $stoppedStudents = $allEnrolled
            ->filter(fn (Student $s): bool => ($s->pivot?->status ?? CourseClass::ENROLLMENT_ACTIVE) === CourseClass::ENROLLMENT_STOPPED)
            ->values();
        $students = $activeStudents->concat($stoppedStudents)->values();

        $studentIds = $students->pluck('id')->all();

        // Préchargement en bloc (zéro N+1)
        $recordsInWindow = AttendanceRecord::query()
            ->where('class_id', $class->id)
            ->whereIn('student_id', $studentIds)
            ->whereDate('date', '>=', $startCarbon->toDateString())
            ->whereDate('date', '<=', $endCarbon->toDateString())
            ->get()
            ->groupBy('student_id');

        $allPresentByStudent = AttendanceRecord::query()
            ->with('courseClass.course:id,price,price_per_session')
            ->whereIn('student_id', $studentIds)
            ->where('status', 'present')
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->groupBy('student_id');

        $allPaymentsByStudent = TuitionPayment::query()
            ->whereIn('student_id', $studentIds)
            ->orderBy('paid_on')
            ->orderBy('id')
            ->get()
            ->groupBy('student_id');

        $inactiveExceptionKeys = [];
        if ($this->hasExceptionsTable()) {
            $allClassIds = $allPresentByStudent->flatten()->pluck('class_id')->push($class->id)->unique()->values();
            ScheduleException::query()
                ->whereIn('class_id', $allClassIds)
                ->whereIn('type', [ScheduleException::TYPE_CANCELLED, ScheduleException::TYPE_MOVED_OUT])
                ->get(['class_id', 'date'])
                ->each(function (ScheduleException $ex) use (&$inactiveExceptionKeys): void {
                    $inactiveExceptionKeys[$ex->class_id.'|'.$ex->date->toDateString()] = true;
                });
        }

        $todayStr = now()->toDateString();
        $studentRows = [];

        foreach ($students->values() as $idx => $student) {
            $studentPresentRecords = $allPresentByStudent->get($student->id, collect());
            $studentPayments = $allPaymentsByStudent->get($student->id, collect());

            $paymentCoverage = $this->getStudentPaidDatesForClass(
                $student,
                $class,
                $studentPresentRecords,
                $studentPayments,
                $inactiveExceptionKeys
            );

            $windowMap = $recordsInWindow
                ->get($student->id, collect())
                ->mapWithKeys(fn (AttendanceRecord $r): array => [$r->date->toDateString() => $r->status]);

            $enrolledDateStr = $student->pivot?->enrolled_at
                ? Carbon::parse($student->pivot->enrolled_at)->toDateString()
                : ($student->created_at?->toDateString() ?? null);

            $cells = [];
            foreach ($sessions as $session) {
                $d = $session['date'];
                $cells[$d] = $this->buildGridCell(
                    session: $session,
                    existingStatus: $windowMap->get($d),
                    paidDates: $paymentCoverage['paid_dates'],
                    enrolledDateStr: $enrolledDateStr,
                    todayStr: $todayStr
                );
            }

            $financials = $this->computeFinancialsFromLoadedData($studentPresentRecords, $studentPayments, $inactiveExceptionKeys);

            $enrollmentStatus = ($student->pivot?->status ?? CourseClass::ENROLLMENT_ACTIVE) === CourseClass::ENROLLMENT_STOPPED
                ? CourseClass::ENROLLMENT_STOPPED
                : CourseClass::ENROLLMENT_ACTIVE;
            $stoppedAt = $student->pivot?->stopped_at
                ? Carbon::parse($student->pivot->stopped_at)->format('d/m/Y')
                : null;

            $studentRows[] = [
                'id' => $student->id,
                'enrollment_id' => (int) ($student->pivot?->id ?? 0),
                'number' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'name' => $student->name,
                'phone' => $student->phone,
                'sessions_left' => (int) $student->sessions_left,
                'enrolled_date' => $enrolledDateStr,
                'enrollment_status' => $enrollmentStatus,
                'is_stopped' => $enrollmentStatus === CourseClass::ENROLLMENT_STOPPED,
                'stopped_at' => $stoppedAt,
                'financials' => $financials,
                'paid_in_class' => $paymentCoverage['paid_sessions_count'],
                'unpaid_in_class' => $paymentCoverage['unpaid_sessions_count'],
                'cells' => $cells,
            ];
        }

        return [
            'class_id' => $class->id,
            'display_name' => $class->display_name,
            'teacher_name' => $class->teacher_display_name,
            'schedule_summary' => $class->scheduleSummary($locale),
            'has_fixed_schedule' => $this->hasFixedSchedule($class),
            'window_start' => $startCarbon->toDateString(),
            'window_end' => $endCarbon->toDateString(),
            'end_month' => $endCarbon->format('Y-m'),
            'prev_end_month' => $endCarbon->copy()->startOfMonth()->subMonth()->format('Y-m'),
            'next_end_month' => $endCarbon->copy()->startOfMonth()->addMonth()->format('Y-m'),
            'months_count' => $monthsCount,
            'months' => array_values($months),
            'total_columns' => count($sessions),
            'active_students_count' => $activeStudents->count(),
            'stopped_students_count' => $stoppedStudents->count(),
            'students' => $studentRows,
        ];
    }

    /**
     * Construit le payload complet pour la page Présences (date + groupes du jour + panneau du groupe sélectionné).
     *
     * @return array<string, mixed>
     */
    public function buildAttendancePagePayload(
        CarbonInterface $date,
        ?int $selectedClassId = null,
        ?string $endMonth = null,
        int $monthsCount = 3
    ): array {
        $dateObj = $date->copy()->startOfDay();
        $dateStr = $dateObj->toDateString();
        $locale = app()->getLocale();

        $allClasses = CourseClass::query()
            ->with(['course:id,name,code,price,price_per_session', 'teacher:id,name', 'schedules.room:id,name'])
            ->withCount(['activeStudents', 'stoppedStudents'])
            ->get()
            ->sortBy(fn (CourseClass $c): string => mb_strtolower($c->display_name))
            ->values();

        $dayGroups = $this->getGroupsForDate($dateObj, $allClasses);

        $selectedClass = $selectedClassId && $selectedClassId > 0
            ? $allClasses->firstWhere('id', $selectedClassId)
            : null;

        $selectedGroupData = null;
        if ($selectedClass !== null) {
            $selectedGroupData = $this->buildSelectedGroupPayload($selectedClass, $dateObj, $endMonth, $monthsCount);
        }

        $activeIds = array_flip(array_column($dayGroups['active_groups'], 'id'));
        $inactiveIds = array_flip(array_column($dayGroups['inactive_exceptions'], 'id'));

        $allClassesList = $allClasses->map(function (CourseClass $c) use ($activeIds, $inactiveIds): array {
            $activeCount = (int) $c->active_students_count;

            return [
                'id' => $c->id,
                'display_name' => $c->display_name,
                'teacher_name' => $c->teacher_display_name,
                'course_name' => $c->course?->name ?? '',
                'price_per_session' => (int) ($c->course?->price_per_session ?: $c->course?->price ?: 0),
                'students_count' => $activeCount,
                'stopped_students_count' => (int) $c->stopped_students_count,
                'students_count_label' => CourseClass::formatStudentCount($activeCount),
                'schedule_summary' => $c->scheduleSummary(),
                'has_fixed_schedule' => $this->hasFixedSchedule($c),
                'has_session_today' => isset($activeIds[$c->id]),
                'has_inactive_exception_today' => isset($inactiveIds[$c->id]),
            ];
        })->values()->all();

        return [
            'date' => $dateStr,
            'date_formatted' => $this->formatLocalizedDate($dateObj, $locale),
            'date_short' => $dateObj->format('d/m/Y'),
            'prev_date' => $dateObj->copy()->subDay()->toDateString(),
            'next_date' => $dateObj->copy()->addDay()->toDateString(),
            'today' => now()->toDateString(),
            'is_today' => $dateObj->isToday(),
            'is_past' => $dateObj->isPast() && ! $dateObj->isToday(),
            'is_future' => $dateObj->gt(now()->startOfDay()),
            'active_groups' => $dayGroups['active_groups'],
            'inactive_exceptions' => $dayGroups['inactive_exceptions'],
            'all_groups' => $allClassesList,
            'selected_class_id' => $selectedClass?->id,
            'selected_group' => $selectedGroupData,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSelectedGroupPayload(
        CourseClass $class,
        CarbonInterface $date,
        ?string $endMonth = null,
        int $monthsCount = 3
    ): array {
        $dateStr = $date->toDateString();
        $session = $this->resolveGroupSessionForDate($class, $date);
        $grid = $this->buildMonthlyGridData($class, $date, $monthsCount, $endMonth);

        $existingOnDate = AttendanceRecord::query()
            ->where('class_id', $class->id)
            ->whereDate('date', $dateStr)
            ->pluck('status', 'student_id');

        $dailyStudents = [];
        $stoppedStudents = [];

        foreach ($grid['students'] as $row) {
            $existing = $existingOnDate->get($row['id']);
            // Système explicite à 3 états : Vide (null) par défaut, aucune absence automatique.
            $status = in_array($existing, ['present', 'absent'], true) ? $existing : null;
            $cellOnDate = $row['cells'][$dateStr] ?? null;

            $item = [
                'id' => $row['id'],
                'enrollment_id' => $row['enrollment_id'],
                'number' => $row['number'],
                'name' => $row['name'],
                'phone' => $row['phone'],
                'sessions_left' => $row['sessions_left'],
                'enrollment_status' => $row['enrollment_status'],
                'is_stopped' => $row['is_stopped'],
                'stopped_at' => $row['stopped_at'],
                'attendance_status' => $status,
                'payment_state' => $cellOnDate['payment_state'] ?? 'none',
                'financials' => $row['financials'],
            ];

            if ($row['is_stopped']) {
                $stoppedStudents[] = $item;
            } else {
                $dailyStudents[] = $item;
            }
        }

        $presentCount = count(array_filter($dailyStudents, fn (array $s): bool => $s['attendance_status'] === 'present'));
        $absentCount = count(array_filter($dailyStudents, fn (array $s): bool => $s['attendance_status'] === 'absent'));
        $unmarkedCount = max(0, count($dailyStudents) - $presentCount - $absentCount);

        return [
            'id' => $class->id,
            'display_name' => $class->display_name,
            'teacher_name' => $class->teacher_display_name,
            'course_name' => $class->course?->name ?? '',
            'price_per_session' => (int) ($class->course?->price_per_session ?: $class->course?->price ?: 0),
            'has_fixed_schedule' => $this->hasFixedSchedule($class),
            'schedule_summary' => $class->scheduleSummary(),
            'students_count' => count($dailyStudents),
            'stopped_students_count' => count($stoppedStudents),
            'students_count_label' => CourseClass::formatStudentCount(count($dailyStudents)),
            'present_count' => $presentCount,
            'absent_count' => $absentCount,
            'unmarked_count' => $unmarkedCount,
            'session' => $session,
            'default_view' => $session['is_active'] ? 'daily' : 'monthly',
            'print_url' => route('admin.attendance.print', ['class_id' => $class->id, 'date' => $dateStr]),
            'daily_students' => $dailyStudents,
            'stopped_students' => $stoppedStudents,
            'grid' => $grid,
            'movable_dates' => $this->getMovableDatesForGroup($class, $date),
        ];
    }

    /**
     * Pointage atomique à 3 états (Vide / + Présent / - Absent) avec garantie anti-doublon,
     * recalcul du solde et retour immédiat de l'état payé/non payé mis à jour pour toute la ligne mensuelle.
     *
     * @return array<string, mixed>
     */
    public function toggleAttendance(
        CourseClass $class,
        Student $student,
        CarbonInterface $date,
        ?string $newStatus,
        ?string $endMonth = null,
        int $monthsCount = 3
    ): array {
        $dateObj = $date->copy()->startOfDay();
        $dateStr = $dateObj->toDateString();
        $normalizedStatus = in_array($newStatus, ['present', 'absent'], true) ? $newStatus : 'none';

        if (! $class->students()->where('students.id', $student->id)->exists()) {
            throw ValidationException::withMessages([
                'student_id' => __('Cet élève n\'est pas inscrit dans ce groupe.'),
            ]);
        }

        $maxAllowedDate = $this->hasFixedSchedule($class)
            ? now()->startOfDay()
            : now()->endOfMonth()->startOfDay();

        if ($dateObj->gt($maxAllowedDate)) {
            throw ValidationException::withMessages([
                'date' => __('Impossible de pointer une séance future.'),
            ]);
        }

        $session = $this->resolveGroupSessionForDate($class, $dateObj);
        if ($session['is_inactive_exception']) {
            throw ValidationException::withMessages([
                'date' => __('Cette séance est annulée ou déplacée : le pointage est bloqué.'),
            ]);
        }

        DB::transaction(function () use ($class, $student, $dateObj, $normalizedStatus): void {
            /** @var Student $lockedStudent */
            $lockedStudent = Student::query()->lockForUpdate()->findOrFail($student->id);

            $prevRecord = AttendanceRecord::query()
                ->where('class_id', $class->id)
                ->where('student_id', $lockedStudent->id)
                ->whereDate('date', $dateObj->toDateString())
                ->lockForUpdate()
                ->first();

            if ($normalizedStatus === 'none') {
                if (! $prevRecord) {
                    return;
                }

                $wasPresentBefore = $prevRecord->status === 'present';
                $prevRecord->delete();

                if ($wasPresentBefore) {
                    $lockedStudent->increment('sessions_left');
                }

                return;
            }

            // Anti-double clic : si le statut est identique, on ne retouche pas au solde
            if ($prevRecord && $prevRecord->status === $normalizedStatus) {
                return;
            }

            $wasPresentBefore = $prevRecord && $prevRecord->status === 'present';
            $isPresentNow = $normalizedStatus === 'present';

            if ($prevRecord) {
                $prevRecord->update(['status' => $normalizedStatus]);
            } else {
                AttendanceRecord::query()->create([
                    'class_id' => $class->id,
                    'student_id' => $lockedStudent->id,
                    'date' => $dateObj,
                    'status' => $normalizedStatus,
                ]);
            }

            if ($isPresentNow && ! $wasPresentBefore) {
                if ($lockedStudent->sessions_left > 0) {
                    $lockedStudent->decrement('sessions_left');
                }
            } elseif (! $isPresentNow && $wasPresentBefore) {
                $lockedStudent->increment('sessions_left');
            }
        });

        $refresh = $this->refreshStudentRowForClass($class, $student, $dateObj, $endMonth, $monthsCount);

        return [
            'success' => true,
            'status' => $normalizedStatus === 'none' ? null : $normalizedStatus,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'date' => $dateStr,
            'sessions_left' => $refresh['sessions_left'],
            'financials' => $refresh['financials'],
            'paid_in_class' => $refresh['paid_in_class'],
            'unpaid_in_class' => $refresh['unpaid_in_class'],
            'cells' => $refresh['cells'],
            'message' => __('Enregistré ✓'),
        ];
    }

    /**
     * Recalcule et renvoie l'état complet (solde + couverture FIFO + cellules) d'un élève pour un groupe.
     * Utilisé après pointage (+/-) ET après paiement rapide depuis la page Présences.
     *
     * @return array<string, mixed>
     */
    public function refreshStudentRowForClass(
        CourseClass $class,
        Student $student,
        CarbonInterface $referenceDate,
        ?string $endMonth = null,
        int $monthsCount = 3
    ): array {
        $student->refresh();
        $class->loadMissing(['course:id,name,code,price,price_per_session', 'schedules.room:id,name']);
        $financials = $this->getStudentFinancials($student);
        $paymentCoverage = $this->getStudentPaidDatesForClass($student, $class);

        $endCarbon = $endMonth !== null && preg_match('/^\d{4}-\d{2}$/', $endMonth)
            ? Carbon::createFromFormat('Y-m', $endMonth)->endOfMonth()
            : $referenceDate->copy()->endOfMonth();
        $startCarbon = $endCarbon->copy()->startOfMonth()->subMonths(max(1, min(6, $monthsCount)) - 1)->startOfMonth();

        $sessions = $this->getGroupSessionsForRange($class, $startCarbon, $endCarbon);
        $windowMap = AttendanceRecord::query()
            ->where('class_id', $class->id)
            ->where('student_id', $student->id)
            ->whereDate('date', '>=', $startCarbon->toDateString())
            ->whereDate('date', '<=', $endCarbon->toDateString())
            ->get()
            ->mapWithKeys(fn (AttendanceRecord $r): array => [$r->date->toDateString() => $r->status]);

        $pivot = DB::table('class_student')
            ->where('class_id', $class->id)
            ->where('student_id', $student->id)
            ->first();
        $enrolledDateStr = $pivot && $pivot->enrolled_at
            ? Carbon::parse($pivot->enrolled_at)->toDateString()
            : ($student->created_at?->toDateString() ?? null);

        $todayStr = now()->toDateString();
        $updatedCells = [];
        foreach ($sessions as $s) {
            $updatedCells[$s['date']] = $this->buildGridCell(
                session: $s,
                existingStatus: $windowMap->get($s['date']),
                paidDates: $paymentCoverage['paid_dates'],
                enrolledDateStr: $enrolledDateStr,
                todayStr: $todayStr
            );
        }

        return [
            'sessions_left' => (int) $student->sessions_left,
            'financials' => $financials,
            'paid_in_class' => $paymentCoverage['paid_sessions_count'],
            'unpaid_in_class' => $paymentCoverage['unpaid_sessions_count'],
            'cells' => $updatedCells,
        ];
    }

    /**
     * Enregistrement groupé (compatibilité complète avec la route POST /attendance).
     *
     * @param  array<int, int>  $presentStudentIds
     */
    public function storeBatchAttendance(CourseClass $class, CarbonInterface $date, array $presentStudentIds): void
    {
        $dateObj = $date->copy()->startOfDay();
        $session = $this->resolveGroupSessionForDate($class, $dateObj);

        if ($session['is_inactive_exception']) {
            throw ValidationException::withMessages([
                'date' => __('Cette séance est annulée ou déplacée : le pointage est bloqué.'),
            ]);
        }

        $class->loadMissing('activeStudents');

        DB::transaction(function () use ($class, $dateObj, $presentStudentIds): void {
            foreach ($class->activeStudents as $student) {
                $isPresent = in_array($student->id, $presentStudentIds, true);
                $newStatus = $isPresent ? 'present' : 'absent';

                /** @var Student $lockedStudent */
                $lockedStudent = Student::query()->lockForUpdate()->findOrFail($student->id);

                $prevRecord = AttendanceRecord::query()
                    ->where('class_id', $class->id)
                    ->where('student_id', $lockedStudent->id)
                    ->whereDate('date', $dateObj->toDateString())
                    ->lockForUpdate()
                    ->first();

                if ($prevRecord && $prevRecord->status === $newStatus) {
                    continue;
                }

                $wasPresentBefore = $prevRecord && $prevRecord->status === 'present';

                if ($prevRecord) {
                    $prevRecord->update(['status' => $newStatus]);
                } else {
                    AttendanceRecord::query()->create([
                        'class_id' => $class->id,
                        'student_id' => $lockedStudent->id,
                        'date' => $dateObj,
                        'status' => $newStatus,
                    ]);
                }

                if ($isPresent && ! $wasPresentBefore) {
                    if ($lockedStudent->sessions_left > 0) {
                        $lockedStudent->decrement('sessions_left');
                    }
                } elseif (! $isPresent && $wasPresentBefore) {
                    $lockedStudent->increment('sessions_left');
                }
            }
        });
    }

    /**
     * Ajoute une séance supplémentaire ponctuelle (`extra`) sans toucher au planning récurrent.
     */
    public function createExtraSession(
        CourseClass $class,
        CarbonInterface $date,
        ?string $startTime = null,
        ?string $endTime = null,
        ?int $roomId = null,
        ?string $note = null,
        ?int $userId = null
    ): ScheduleException {
        $dateObj = $date->copy()->startOfDay();
        $dateStr = $dateObj->toDateString();

        return DB::transaction(function () use ($class, $dateObj, $dateStr, $startTime, $endTime, $roomId, $note, $userId): ScheduleException {
            $current = $this->resolveGroupSessionForDate($class, $dateObj);

            if ($current['is_active']) {
                throw ValidationException::withMessages([
                    'date' => __('Ce groupe a déjà une séance active à cette date.'),
                ]);
            }

            if ($current['is_inactive_exception']) {
                throw ValidationException::withMessages([
                    'date' => __('Une annulation ou un déplacement existe déjà pour ce groupe à cette date. Supprimez d\'abord cette exception si vous souhaitez rétablir la séance.'),
                ]);
            }

            [$resolvedStart, $resolvedEnd, $resolvedRoom] = $this->resolveFallbackSlot($class, $startTime, $endTime, $roomId);

            return ScheduleException::query()->create([
                'class_id' => $class->id,
                'date' => $dateStr,
                'type' => ScheduleException::TYPE_EXTRA,
                'start_time' => $resolvedStart,
                'end_time' => $resolvedEnd,
                'room_id' => $resolvedRoom,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Déplace ponctuellement une séance (`moved_out` sur la date d'origine + `moved_in` sur la date cible).
     *
     * @return array{moved_out: ScheduleException, moved_in: ScheduleException}
     */
    public function moveSession(
        CourseClass $class,
        CarbonInterface $originalDate,
        CarbonInterface $targetDate,
        ?string $startTime = null,
        ?string $endTime = null,
        ?int $roomId = null,
        ?string $note = null,
        ?int $userId = null
    ): array {
        $origObj = $originalDate->copy()->startOfDay();
        $targetObj = $targetDate->copy()->startOfDay();

        if ($origObj->equalTo($targetObj)) {
            throw ValidationException::withMessages([
                'original_date' => __('La date d\'origine et la nouvelle date doivent être différentes.'),
            ]);
        }

        return DB::transaction(function () use ($class, $origObj, $targetObj, $startTime, $endTime, $roomId, $note, $userId): array {
            $origSession = $this->resolveGroupSessionForDate($class, $origObj);
            if ($origSession['status'] !== 'regular') {
                throw ValidationException::withMessages([
                    'original_date' => __('Aucune séance régulière déplaçable n\'est prévue pour ce groupe à la date d\'origine.'),
                ]);
            }

            $presentCount = AttendanceRecord::query()
                ->where('class_id', $class->id)
                ->whereDate('date', $origObj->toDateString())
                ->where('status', 'present')
                ->count();

            if ($presentCount > 0) {
                throw ValidationException::withMessages([
                    'original_date' => __('Impossible de déplacer cette séance : :count élève(s) sont déjà pointé(s) présent(s) à la date d\'origine.', ['count' => $presentCount]),
                ]);
            }

            $targetSession = $this->resolveGroupSessionForDate($class, $targetObj);
            if ($targetSession['is_active']) {
                throw ValidationException::withMessages([
                    'target_date' => __('Ce groupe a déjà une séance active à la date de destination.'),
                ]);
            }

            if ($targetSession['is_inactive_exception']) {
                throw ValidationException::withMessages([
                    'target_date' => __('Une exception existe déjà pour ce groupe à la date de destination. Supprimez-la d\'abord.'),
                ]);
            }

            // Supprime d'éventuelles lignes d'absence résiduelles sur la date déplacée afin qu'aucune absence ne persiste
            AttendanceRecord::query()
                ->where('class_id', $class->id)
                ->whereDate('date', $origObj->toDateString())
                ->where('status', 'absent')
                ->delete();

            [$resolvedStart, $resolvedEnd, $resolvedRoom] = $this->resolveFallbackSlot(
                $class,
                $startTime ?? $origSession['start_time'],
                $endTime ?? $origSession['end_time'],
                $roomId ?? $origSession['room_id']
            );

            $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;

            $movedOut = ScheduleException::query()->create([
                'class_id' => $class->id,
                'date' => $origObj->toDateString(),
                'type' => ScheduleException::TYPE_MOVED_OUT,
                'original_date' => $targetObj->toDateString(),
                'start_time' => $origSession['start_time'],
                'end_time' => $origSession['end_time'],
                'room_id' => $origSession['room_id'],
                'note' => $cleanNote,
                'created_by' => $userId,
            ]);

            $movedIn = ScheduleException::query()->create([
                'class_id' => $class->id,
                'date' => $targetObj->toDateString(),
                'type' => ScheduleException::TYPE_MOVED_IN,
                'linked_exception_id' => $movedOut->id,
                'original_date' => $origObj->toDateString(),
                'start_time' => $resolvedStart,
                'end_time' => $resolvedEnd,
                'room_id' => $resolvedRoom,
                'note' => $cleanNote,
                'created_by' => $userId,
            ]);

            $movedOut->update(['linked_exception_id' => $movedIn->id]);

            return ['moved_out' => $movedOut, 'moved_in' => $movedIn];
        });
    }

    /**
     * Annule ponctuellement une séance fixe (`cancelled`) sans aucune absence générée.
     */
    public function cancelSession(
        CourseClass $class,
        CarbonInterface $date,
        ?string $note = null,
        ?int $userId = null
    ): ScheduleException {
        $dateObj = $date->copy()->startOfDay();
        $dateStr = $dateObj->toDateString();

        return DB::transaction(function () use ($class, $dateObj, $dateStr, $note, $userId): ScheduleException {
            $current = $this->resolveGroupSessionForDate($class, $dateObj);

            if ($current['status'] !== 'regular') {
                throw ValidationException::withMessages([
                    'date' => __('Seule une séance régulière active peut être annulée ponctuellement. Pour une séance ajoutée ou déplacée, utilisez le bouton Supprimer l\'exception.'),
                ]);
            }

            $presentCount = AttendanceRecord::query()
                ->where('class_id', $class->id)
                ->whereDate('date', $dateStr)
                ->where('status', 'present')
                ->count();

            if ($presentCount > 0) {
                throw ValidationException::withMessages([
                    'date' => __('Impossible d\'annuler cette séance : :count élève(s) sont déjà pointé(s) présent(s). Retirez leurs présences d\'abord.', ['count' => $presentCount]),
                ]);
            }

            AttendanceRecord::query()
                ->where('class_id', $class->id)
                ->whereDate('date', $dateStr)
                ->where('status', 'absent')
                ->delete();

            return ScheduleException::query()->create([
                'class_id' => $class->id,
                'date' => $dateStr,
                'type' => ScheduleException::TYPE_CANCELLED,
                'start_time' => $current['start_time'],
                'end_time' => $current['end_time'],
                'room_id' => $current['room_id'],
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Supprime une exception créée par erreur (et son binôme lié s'il s'agit d'un déplacement).
     * Bloque proprement si des présences (`present`) existent déjà sur la séance exceptionnelle supprimée.
     */
    public function deleteException(ScheduleException $exception): void
    {
        DB::transaction(function () use ($exception): void {
            /** @var ScheduleException $locked */
            $locked = ScheduleException::query()->lockForUpdate()->findOrFail($exception->id);

            $paired = null;
            if ($locked->linked_exception_id !== null) {
                $paired = ScheduleException::query()->lockForUpdate()->find($locked->linked_exception_id);
            }
            if ($paired === null) {
                $paired = ScheduleException::query()
                    ->where('linked_exception_id', $locked->id)
                    ->lockForUpdate()
                    ->first();
            }

            $toDelete = array_values(array_filter([$locked, $paired]));

            foreach ($toDelete as $item) {
                if ($item->isActiveAddition()) {
                    $presentCount = AttendanceRecord::query()
                        ->where('class_id', $item->class_id)
                        ->whereDate('date', $item->date->toDateString())
                        ->where('status', 'present')
                        ->count();

                    if ($presentCount > 0) {
                        throw ValidationException::withMessages([
                            'exception' => __('Impossible de supprimer cette séance : :count élève(s) sont déjà pointé(s) présent(s) le :date. Retirez leurs présences d\'abord.', [
                                'count' => $presentCount,
                                'date' => $item->date->format('d/m/Y'),
                            ]),
                        ]);
                    }
                }
            }

            // Nettoyage des absences résiduelles sur une séance ajoutée/déplacée supprimée
            foreach ($toDelete as $item) {
                if ($item->isActiveAddition()) {
                    AttendanceRecord::query()
                        ->where('class_id', $item->class_id)
                        ->whereDate('date', $item->date->toDateString())
                        ->where('status', 'absent')
                        ->delete();
                }
            }

            // Délie d'abord les clés étrangères croisées puis supprime
            foreach ($toDelete as $item) {
                if ($item->linked_exception_id !== null) {
                    $item->update(['linked_exception_id' => null]);
                }
            }

            foreach ($toDelete as $item) {
                $item->delete();
            }
        });
    }

    /**
     * @param  Collection<int, TuitionPayment>  $payments
     */
    private function countCoveredSessionsFromPayments(Collection $payments, int $sessionPrice): int
    {
        $fromPurchased = 0;
        $amountWithoutSessions = 0;

        foreach ($payments as $payment) {
            $purchased = (int) ($payment->sessions_purchased ?? 0);
            if ($purchased > 0) {
                $fromPurchased += $purchased;
            } else {
                $amountWithoutSessions += max(0, (int) ($payment->amount ?? 0));
            }
        }

        $fromAmount = $sessionPrice > 0 ? intdiv($amountWithoutSessions, $sessionPrice) : 0;

        return $fromPurchased + $fromAmount;
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $presentRecords
     * @param  Collection<int, TuitionPayment>  $payments
     * @param  array<string, bool>  $inactiveExceptionKeys
     * @return array<string, int>
     */
    private function computeFinancialsFromLoadedData(
        Collection $presentRecords,
        Collection $payments,
        array $inactiveExceptionKeys
    ): array {
        $valid = $presentRecords->filter(
            fn (AttendanceRecord $r): bool => ! isset($inactiveExceptionKeys[$r->class_id.'|'.$r->date->toDateString()])
        );

        $attendedSessions = $valid->count();
        $totalDueAmount = 0;

        foreach ($valid as $record) {
            $totalDueAmount += (int) ($record->courseClass?->course?->price_per_session ?: $record->courseClass?->course?->price ?: 0);
        }

        $paidSessions = (int) $payments->sum('sessions_purchased');
        $totalPaidAmount = (int) $payments->sum('amount');

        return [
            'attended_sessions' => $attendedSessions,
            'paid_sessions' => $paidSessions,
            'unpaid_sessions' => max(0, $attendedSessions - $paidSessions),
            'total_due_amount' => $totalDueAmount,
            'total_paid_amount' => $totalPaidAmount,
            'remaining_due_amount' => max(0, $totalDueAmount - $totalPaidAmount),
            'advance_amount' => max(0, $totalPaidAmount - $totalDueAmount),
        ];
    }

    /**
     * @param  array<string, mixed>  $session
     * @param  array<string, bool>  $paidDates
     * @return array<string, mixed>
     */
    private function buildGridCell(
        array $session,
        ?string $existingStatus,
        array $paidDates,
        ?string $enrolledDateStr,
        string $todayStr
    ): array {
        $d = $session['date'];

        if ($session['is_inactive_exception']) {
            return [
                'status' => null,
                'symbol' => '',
                'payment_state' => 'none',
                'clickable' => false,
                'cell_state' => $session['status'], // cancelled | moved_out
            ];
        }

        if ($existingStatus === 'present') {
            $isPaid = isset($paidDates[$d]);

            return [
                'status' => 'present',
                'symbol' => '+',
                'payment_state' => $isPaid ? 'paid' : 'unpaid',
                'clickable' => ! $session['is_future'],
                'cell_state' => $isPaid ? 'present_paid' : 'present_unpaid',
            ];
        }

        if ($existingStatus === 'absent') {
            return [
                'status' => 'absent',
                'symbol' => '-',
                'payment_state' => 'none',
                'clickable' => ! $session['is_future'],
                'cell_state' => 'absent',
            ];
        }

        // Pas de ligne en base pour cette date : reste Vide (aucune absence automatique)
        if ($session['is_future'] ?? ($d > $todayStr)) {
            return [
                'status' => null,
                'symbol' => '',
                'payment_state' => 'none',
                'clickable' => false,
                'cell_state' => 'future',
            ];
        }

        return [
            'status' => null,
            'symbol' => '',
            'payment_state' => 'none',
            'clickable' => true,
            'cell_state' => 'empty',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionPayload(
        CarbonInterface $date,
        string $status,
        bool $isActive,
        bool $isFuture,
        ?string $startTime = null,
        ?string $endTime = null,
        ?int $roomId = null,
        ?string $roomName = null,
        ?ScheduleException $exception = null,
        ?string $originalDate = null,
        ?string $targetDate = null,
    ): array {
        $locale = app()->getLocale();
        $dayKey = strtolower($date->englishDayOfWeek);

        return [
            'date' => $date->toDateString(),
            'short_date' => $date->format('d/m'),
            'day_short' => ($locale === 'ar' ? self::DAY_SHORT_AR : self::DAY_SHORT_FR)[$dayKey] ?? $date->format('D'),
            'status' => $status,
            'is_active' => $isActive,
            'is_inactive_exception' => in_array($status, [ScheduleException::TYPE_CANCELLED, ScheduleException::TYPE_MOVED_OUT], true),
            'is_future' => $isFuture,
            'can_mark_attendance' => $isActive && ! $isFuture,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'room_id' => $roomId,
            'room_name' => $roomName,
            'exception_id' => $exception?->id,
            'note' => $exception?->note,
            'original_date' => $originalDate,
            'original_date_short' => $originalDate ? Carbon::parse($originalDate)->format('d/m') : null,
            'target_date' => $targetDate,
            'target_date_short' => $targetDate ? Carbon::parse($targetDate)->format('d/m') : null,
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?int}
     */
    private function resolveFallbackSlot(CourseClass $class, ?string $startTime, ?string $endTime, ?int $roomId): array
    {
        $firstSlot = $class->relationLoaded('schedules')
            ? $class->schedules->first()
            : $class->schedules()->first();

        return [
            $startTime ?: ($firstSlot ? $this->formatTime($firstSlot->start_time) : null),
            $endTime ?: ($firstSlot ? $this->formatTime($firstSlot->end_time) : null),
            $roomId ?: $firstSlot?->room_id,
        ];
    }

    private function formatTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('H:i');
        }

        return substr((string) $value, 0, 5);
    }
}
