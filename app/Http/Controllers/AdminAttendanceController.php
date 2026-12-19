<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\CourseClass;
use App\Models\Room;
use App\Models\ScheduleException;
use App\Models\Student;
use App\Support\AttendanceScheduleService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAttendanceController extends Controller
{
    public function __construct(
        private AttendanceScheduleService $attendanceService,
    ) {}

    public function index(Request $request): View
    {
        $dateObj = $this->parseDateOrToday($request->query('date'));
        $selectedClassId = $request->integer('group') ?: $request->integer('class_id');
        $endMonth = $request->query('end_month');
        $monthsCount = max(1, min(6, $request->integer('months', 3)));

        $payload = $this->attendanceService->buildAttendancePagePayload(
            date: $dateObj,
            selectedClassId: $selectedClassId > 0 ? $selectedClassId : null,
            endMonth: is_string($endMonth) ? $endMonth : null,
            monthsCount: $monthsCount,
        );

        $rooms = Room::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.attendance', [
            'initialPayload' => $payload,
            'rooms' => $rooms,
            'isRtl' => app()->getLocale() === 'ar',
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $dateObj = $this->parseDateOrToday($request->query('date'));
        $selectedClassId = $request->integer('group') ?: $request->integer('class_id');
        $endMonth = $request->query('end_month');
        $monthsCount = max(1, min(6, $request->integer('months', 3)));

        $payload = $this->attendanceService->buildAttendancePagePayload(
            date: $dateObj,
            selectedClassId: $selectedClassId > 0 ? $selectedClassId : null,
            endMonth: is_string($endMonth) ? $endMonth : null,
            monthsCount: $monthsCount,
        );

        return response()->json($payload);
    }

    public function movableDates(Request $request): JsonResponse
    {
        $classId = $request->integer('class_id');
        if ($classId <= 0) {
            return response()->json(['movable_dates' => []]);
        }

        $class = CourseClass::with(['schedules.room:id,name'])->findOrFail($classId);
        $dateObj = $this->parseDateOrToday($request->query('date'));

        return response()->json([
            'class_id' => $class->id,
            'movable_dates' => $this->attendanceService->getMovableDatesForGroup($class, $dateObj),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'date' => ['required', 'date'],
            'attendance' => ['nullable', 'array'],
            'attendance.*' => ['integer', 'exists:students,id'],
        ]);

        $class = CourseClass::with('students')->findOrFail((int) $validated['class_id']);
        $date = Carbon::parse($validated['date'])->startOfDay();
        $presentStudentIds = array_map('intval', $validated['attendance'] ?? []);

        $this->attendanceService->storeBatchAttendance($class, $date, $presentStudentIds);

        return redirect()
            ->route('admin.attendance', ['group' => $class->id, 'date' => $validated['date']])
            ->with('success', __('Présences enregistrées et soldes mis à jour avec succès.'));
    }

    public function toggleStudent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'date' => ['required', 'date'],
            'status' => ['nullable', Rule::in(['present', 'absent', 'none', 'empty', 'clear'])],
            'end_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'months' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);

        $class = CourseClass::findOrFail((int) $validated['class_id']);
        $student = Student::findOrFail((int) $validated['student_id']);
        $date = Carbon::parse($validated['date'])->startOfDay();

        $result = $this->attendanceService->toggleAttendance(
            class: $class,
            student: $student,
            date: $date,
            newStatus: $validated['status'] ?? 'none',
            endMonth: $validated['end_month'] ?? null,
            monthsCount: (int) ($validated['months'] ?? 3),
        );

        return response()->json($result);
    }

    public function storeExtraSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'note' => ['nullable', 'string', 'max:255'],
            'view_date' => ['nullable', 'date'],
            'selected_class_id' => ['nullable', 'integer'],
            'end_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $class = CourseClass::with(['course', 'teacher', 'schedules'])->findOrFail((int) $validated['class_id']);
        $date = Carbon::parse($validated['date'])->startOfDay();

        $exception = $this->attendanceService->createExtraSession(
            class: $class,
            date: $date,
            startTime: $validated['start_time'] ?? null,
            endTime: $validated['end_time'] ?? null,
            roomId: isset($validated['room_id']) ? (int) $validated['room_id'] : null,
            note: $validated['note'] ?? null,
            userId: $request->user()?->id,
        );

        $viewDate = $this->parseDateOrToday($validated['view_date'] ?? $validated['date']);
        $selectedId = (int) ($validated['selected_class_id'] ?? $class->id);

        return response()->json([
            'success' => true,
            'message' => __('Séance supplémentaire ajoutée avec succès.'),
            'exception_id' => $exception->id,
            'payload' => $this->attendanceService->buildAttendancePagePayload(
                date: $viewDate,
                selectedClassId: $selectedId > 0 ? $selectedId : $class->id,
                endMonth: $validated['end_month'] ?? null,
            ),
        ], 201);
    }

    public function moveSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'original_date' => ['required', 'date'],
            'target_date' => ['required', 'date', 'different:original_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'note' => ['nullable', 'string', 'max:255'],
            'view_date' => ['nullable', 'date'],
            'selected_class_id' => ['nullable', 'integer'],
            'end_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $class = CourseClass::with(['course', 'teacher', 'schedules'])->findOrFail((int) $validated['class_id']);

        $result = $this->attendanceService->moveSession(
            class: $class,
            originalDate: Carbon::parse($validated['original_date'])->startOfDay(),
            targetDate: Carbon::parse($validated['target_date'])->startOfDay(),
            startTime: $validated['start_time'] ?? null,
            endTime: $validated['end_time'] ?? null,
            roomId: isset($validated['room_id']) ? (int) $validated['room_id'] : null,
            note: $validated['note'] ?? null,
            userId: $request->user()?->id,
        );

        $viewDate = $this->parseDateOrToday($validated['view_date'] ?? $validated['target_date']);
        $selectedId = (int) ($validated['selected_class_id'] ?? $class->id);

        return response()->json([
            'success' => true,
            'message' => __('Séance déplacée temporairement avec succès.'),
            'moved_out_id' => $result['moved_out']->id,
            'moved_in_id' => $result['moved_in']->id,
            'payload' => $this->attendanceService->buildAttendancePagePayload(
                date: $viewDate,
                selectedClassId: $selectedId > 0 ? $selectedId : $class->id,
                endMonth: $validated['end_month'] ?? null,
            ),
        ], 201);
    }

    public function cancelSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'view_date' => ['nullable', 'date'],
            'selected_class_id' => ['nullable', 'integer'],
            'end_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $class = CourseClass::with(['course', 'teacher', 'schedules'])->findOrFail((int) $validated['class_id']);

        $exception = $this->attendanceService->cancelSession(
            class: $class,
            date: Carbon::parse($validated['date'])->startOfDay(),
            note: $validated['note'] ?? null,
            userId: $request->user()?->id,
        );

        $viewDate = $this->parseDateOrToday($validated['view_date'] ?? $validated['date']);
        $selectedId = (int) ($validated['selected_class_id'] ?? $class->id);

        return response()->json([
            'success' => true,
            'message' => __('Séance annulée ponctuellement.'),
            'exception_id' => $exception->id,
            'payload' => $this->attendanceService->buildAttendancePagePayload(
                date: $viewDate,
                selectedClassId: $selectedId > 0 ? $selectedId : null,
                endMonth: $validated['end_month'] ?? null,
            ),
        ], 201);
    }

    public function destroyException(Request $request, ScheduleException $exception): JsonResponse
    {
        $classId = (int) $exception->class_id;
        $fallbackDate = $exception->date->toDateString();

        $this->attendanceService->deleteException($exception);

        $viewDate = $this->parseDateOrToday($request->input('view_date') ?? $request->query('view_date') ?? $fallbackDate);
        $selectedId = $request->integer('selected_class_id') ?: $classId;
        $endMonth = $request->input('end_month') ?? $request->query('end_month');

        return response()->json([
            'success' => true,
            'message' => __('Exception supprimée avec succès.'),
            'payload' => $this->attendanceService->buildAttendancePagePayload(
                date: $viewDate,
                selectedClassId: $selectedId > 0 ? $selectedId : null,
                endMonth: is_string($endMonth) ? $endMonth : null,
            ),
        ]);
    }

    public function printSheet(Request $request): View
    {
        $classId = $request->integer('group') ?: $request->integer('class_id');
        $dateObj = $this->parseDateOrToday($request->query('date'));
        $date = $dateObj->toDateString();

        $selectedClass = CourseClass::with(['students', 'course', 'teacher', 'schedules.room'])->findOrFail($classId);

        $session = $this->attendanceService->resolveGroupSessionForDate($selectedClass, $dateObj);

        $existingRecords = AttendanceRecord::query()
            ->where('class_id', $classId)
            ->whereDate('date', $date)
            ->pluck('status', 'student_id');

        // Sur la feuille d'émargement : ordre d'inscription (class_student.id ASC),
        // tous les élèves actifs + les arrêtés ayant un pointage enregistré à cette date.
        $students = $selectedClass->students
            ->filter(function (Student $student) use ($existingRecords): bool {
                $isStopped = ($student->pivot?->status ?? CourseClass::ENROLLMENT_ACTIVE) === CourseClass::ENROLLMENT_STOPPED;

                return ! $isStopped || $existingRecords->has($student->id);
            })
            ->sortBy([
                fn (Student $a, Student $b): int => (($a->pivot?->status === CourseClass::ENROLLMENT_STOPPED) ? 1 : 0) <=> (($b->pivot?->status === CourseClass::ENROLLMENT_STOPPED) ? 1 : 0),
                fn (Student $a, Student $b): int => ((int) ($a->pivot?->id ?? 0)) <=> ((int) ($b->pivot?->id ?? 0)),
            ])
            ->values();

        $students->each(function (Student $student) use ($existingRecords): void {
            $status = $existingRecords->get($student->id);
            $student->attendance_status = in_array($status, ['present', 'absent'], true) ? $status : null;
            $student->is_stopped_in_class = ($student->pivot?->status ?? CourseClass::ENROLLMENT_ACTIVE) === CourseClass::ENROLLMENT_STOPPED;
        });

        return view('admin.attendance-sheet-a4', [
            'selectedClass' => $selectedClass,
            'students' => $students,
            'date' => $date,
            'session' => $session,
        ]);
    }

    private function parseDateOrToday(mixed $raw): CarbonInterface
    {
        if (is_string($raw) && trim($raw) !== '') {
            try {
                return Carbon::parse($raw)->startOfDay();
            } catch (\Throwable) {
                // Repli sur aujourd'hui si la date est invalide
            }
        }

        return Carbon::instance(now())->startOfDay();
    }
}
