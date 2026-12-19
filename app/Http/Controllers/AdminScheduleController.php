<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Support\RoleNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminScheduleController extends Controller
{
    public function __construct(
        private RoleNotificationService $roleNotificationService,
    ) {}

    public function index(Request $request): View
    {
        $day = strtolower((string) $request->query('day', ''));
        $teacherId = (int) $request->query('teacher_id', 0);
        $classId = (int) $request->query('class_id', 0);
        $roomId = (int) $request->query('room_id', 0);

        $validDays = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        if (! in_array($day, $validDays, true)) {
            $day = '';
        }

        $query = Schedule::query()
            ->with([
                'class.course:id,name,code',
                'class.teacher:id,name',
                'room:id,name',
            ])
            ->when($day !== '', fn ($q) => $q->where('day_of_week', $day))
            ->when($roomId > 0, fn ($q) => $q->where('room_id', $roomId))
            ->when($classId > 0, fn ($q) => $q->where('class_id', $classId))
            ->when($teacherId > 0, function ($q) use ($teacherId): void {
                $q->whereHas('class', fn ($classQuery) => $classQuery->where('teacher_id', $teacherId));
            });

        $schedules = $query
            ->orderByRaw("CASE day_of_week WHEN 'saturday' THEN 1 WHEN 'sunday' THEN 2 WHEN 'monday' THEN 3 WHEN 'tuesday' THEN 4 WHEN 'wednesday' THEN 5 WHEN 'thursday' THEN 6 WHEN 'friday' THEN 7 END")
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        return view('admin.schedule', [
            'schedules' => $schedules,
            'teachers' => \App\Models\Teacher::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'groups' => CourseClass::query()
                ->with(['course:id,name,code', 'teacher:id,name'])
                ->orderBy('id')
                ->get(['id', 'name', 'course_id', 'teacher_id', 'capacity']),
            'rooms' => Room::query()->orderBy('name')->get(['id', 'name']),
            'selectedDay' => $day,
            'selectedTeacherId' => $teacherId,
            'selectedClassId' => $classId,
            'selectedRoomId' => $roomId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSchedulePayload($request);

        $class = CourseClass::query()
            ->with('teacher:id')
            ->findOrFail((int) $validated['class_id']);

        // Si aucun champ horaire/salle n'est rempli, on ne crée pas de ligne vide inutile (aucun blocage).
        if (
            empty($validated['day_of_week'])
            && empty($validated['start_time'])
            && empty($validated['end_time'])
            && empty($validated['room_id'])
        ) {
            return $this->redirectAfterScheduleStore($request)
                ->with('success', __('Aucun créneau horaire défini : le groupe reste accessible sans horaire fixe.'));
        }

        $schedule = Schedule::query()->create([
            'class_id' => $class->id,
            'room_id' => $validated['room_id'] ?? null,
            'day_of_week' => $validated['day_of_week'] ?? null,
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
        ]);

        $this->roleNotificationService->notifyScheduleChanged($schedule, $request->user(), 'created');

        return $this->redirectAfterScheduleStore($request)
            ->with('success', __('Créneau horaire créé avec succès.'));
    }

    private function redirectAfterScheduleStore(Request $request): RedirectResponse
    {
        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '' && str_contains($referer, '/groups')) {
            return redirect()->back();
        }

        return redirect()->route('admin.schedule.index');
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $validated = $this->validateSchedulePayload($request);

        $class = CourseClass::query()
            ->with('teacher:id')
            ->findOrFail((int) $validated['class_id']);

        $schedule->update([
            'class_id' => $class->id,
            'room_id' => $validated['room_id'] ?? null,
            'day_of_week' => $validated['day_of_week'] ?? null,
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
        ]);

        $this->roleNotificationService->notifyScheduleChanged($schedule->refresh(), $request->user(), 'updated');

        return redirect()
            ->route('admin.schedule.index')
            ->with('success', __('Créneau horaire modifié avec succès.'));
    }

    public function destroy(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->roleNotificationService->notifyScheduleChanged($schedule, $request->user(), 'cancelled');

        $schedule->delete();

        return redirect()
            ->route('admin.schedule.index')
            ->with('success', 'Créneau horaire supprimé avec succès.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchedulePayload(Request $request): array
    {
        $dayMap = [
            'lundi' => 'monday',
            'mardi' => 'tuesday',
            'mercredi' => 'wednesday',
            'jeudi' => 'thursday',
            'vendredi' => 'friday',
            'samedi' => 'saturday',
            'dimanche' => 'sunday',
        ];

        if ($request->has('day_of_week')) {
            $inputDay = strtolower(trim((string) $request->input('day_of_week')));
            if ($inputDay === '') {
                $request->merge(['day_of_week' => null]);
            } elseif (isset($dayMap[$inputDay])) {
                $request->merge(['day_of_week' => $dayMap[$inputDay]]);
            } else {
                $request->merge(['day_of_week' => $inputDay]);
            }
        }

        foreach (['start_time', 'end_time', 'room_id'] as $optField) {
            if ($request->has($optField) && trim((string) $request->input($optField)) === '') {
                $request->merge([$optField => null]);
            }
        }

        $endTimeRules = ['nullable', 'date_format:H:i'];
        if ($request->filled('start_time') && $request->filled('end_time')) {
            $endTimeRules[] = 'after:start_time';
        }

        return $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'day_of_week' => ['nullable', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => $endTimeRules,
        ]);
    }
}
