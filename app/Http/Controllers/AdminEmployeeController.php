<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminEmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $teachers = Teacher::query()
            ->with([
                'taughtClasses:id,teacher_id,course_id',
                'taughtClasses.course:id,name',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($innerQuery) use ($search): void {
                    $innerQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('preferred_language', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->get();

        $teacherLanguageMap = [];
        $allLanguages = collect();

        foreach ($teachers as $teacher) {
            $tags = $this->teacherLanguageTags($teacher);
            $teacherLanguageMap[$teacher->id] = $tags;
            $allLanguages = $allLanguages->merge($tags);
        }

        $activeTeachers = $teachers->count();

        return view('admin.employees', [
            'search' => $search,
            'teachers' => $teachers,
            'teacherLanguageMap' => $teacherLanguageMap,
            'languageOptions' => ['english', 'french', 'spanish', 'german', 'arabic', 'italian', 'mandarin', 'turkish'],
            'totalActiveStaff' => $activeTeachers,
            'activeTeachers' => $activeTeachers,
            'activeLanguages' => $allLanguages->unique()->count(),
        ]);
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:teachers,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'preferred_language' => ['nullable', Rule::in($this->allowedLanguages())],
            'commission_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        Teacher::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'preferred_language' => $validated['preferred_language'] ?? null,
            'commission_percentage' => isset($validated['commission_percentage']) ? (int) $validated['commission_percentage'] : 50,
            'bio' => $validated['bio'] ?? null,
            'status' => 'active',
        ]);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Compte enseignant créé avec succès.');
    }

    public function updateTeacher(Request $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('teachers', 'email')->ignore($teacher->id)],
            'phone' => ['nullable', 'string', 'max:25'],
            'preferred_language' => ['nullable', Rule::in($this->allowedLanguages())],
            'commission_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $teacher->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'preferred_language' => $validated['preferred_language'] ?? null,
            'commission_percentage' => isset($validated['commission_percentage']) ? (int) $validated['commission_percentage'] : 50,
            'bio' => $validated['bio'] ?? null,
        ]);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Compte enseignant mis à jour avec succès.');
    }

    public function destroyTeacher(Request $request, Teacher $teacher): RedirectResponse
    {
        $groupsCount = CourseClass::query()->where('teacher_id', $teacher->id)->count();

        if ($groupsCount > 0) {
            return redirect()
                ->route('admin.employees.index')
                ->with('error', __('Impossible de supprimer cet enseignant : il est encore assigné à :count groupe(s). Réaffectez d\'abord ces groupes.', ['count' => $groupsCount]));
        }

        DB::transaction(function () use ($teacher): void {
            $teacher->delete();
        });

        return redirect()
            ->route('admin.employees.index')
            ->with('success', __('Compte enseignant supprimé avec succès.'));
    }

    public function showTeacher(Teacher $teacher): View
    {
        $financials = $teacher->calculateFinancials();
        $taughtClasses = CourseClass::with(['course', 'students'])->where('teacher_id', $teacher->id)->get();

        $classIds = $taughtClasses->pluck('id');
        $sessionHistory = DB::table('attendance_records')
            ->join('classes', 'classes.id', '=', 'attendance_records.class_id')
            ->leftJoin('courses', 'courses.id', '=', 'classes.course_id')
            ->whereIn('attendance_records.class_id', $classIds)
            ->where('attendance_records.status', 'present')
            ->select(
                'attendance_records.date',
                'attendance_records.class_id',
                'courses.name as course_name',
                'courses.price_per_session',
                DB::raw('count(*) as present_count')
            )
            ->groupBy('attendance_records.date', 'attendance_records.class_id', 'courses.name', 'courses.price_per_session')
            ->orderBy('attendance_records.date', 'desc')
            ->get();

        $employeePayments = \App\Models\EmployeePayment::where('employee_id', $teacher->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.teachers.show', [
            'teacher' => $teacher,
            'financials' => $financials,
            'taughtClasses' => $taughtClasses,
            'sessionHistory' => $sessionHistory,
            'employeePayments' => $employeePayments,
        ]);
    }

    public function printTeacher(Teacher $teacher): View
    {
        $financials = $teacher->calculateFinancials();
        $taughtClasses = CourseClass::with(['course', 'students'])->where('teacher_id', $teacher->id)->get();

        $classIds = $taughtClasses->pluck('id');
        $sessionHistory = DB::table('attendance_records')
            ->join('classes', 'classes.id', '=', 'attendance_records.class_id')
            ->leftJoin('courses', 'courses.id', '=', 'classes.course_id')
            ->whereIn('attendance_records.class_id', $classIds)
            ->where('attendance_records.status', 'present')
            ->select(
                'attendance_records.date',
                'attendance_records.class_id',
                'courses.name as course_name',
                'courses.price_per_session',
                DB::raw('count(*) as present_count')
            )
            ->groupBy('attendance_records.date', 'attendance_records.class_id', 'courses.name', 'courses.price_per_session')
            ->orderBy('attendance_records.date', 'desc')
            ->get();

        $employeePayments = \App\Models\EmployeePayment::where('employee_id', $teacher->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.teachers.print-a4', [
            'teacher' => $teacher,
            'financials' => $financials,
            'taughtClasses' => $taughtClasses,
            'sessionHistory' => $sessionHistory,
            'employeePayments' => $employeePayments,
        ]);
    }

    /**
     * @return list<string>
     */
    private function teacherLanguageTags(Teacher $teacher): array
    {
        $tags = collect();

        if ($teacher->preferred_language !== null && $teacher->preferred_language !== '') {
            $tags->push(strtoupper((string) $teacher->preferred_language));
        }

        foreach ($teacher->taughtClasses as $group) {
            $courseName = (string) ($group->course?->name ?? '');
            $language = $this->extractLanguageName($courseName);

            if ($language !== null) {
                $tags->push(strtoupper($language));
            }
        }

        return $tags
            ->filter()
            ->map(fn ($tag): string => trim((string) $tag))
            ->unique()
            ->take(4)
            ->values()
            ->all();
    }

    private function extractLanguageName(string $courseName): ?string
    {
        if ($courseName === '') {
            return null;
        }

        $firstWord = (string) preg_replace('/[^A-Za-z]/', '', (string) explode(' ', trim($courseName))[0]);

        return $firstWord !== '' ? $firstWord : null;
    }

    /**
     * @return list<string>
     */
    private function allowedLanguages(): array
    {
        return ['english', 'french', 'spanish', 'german', 'arabic', 'italian', 'mandarin', 'turkish'];
    }
}
