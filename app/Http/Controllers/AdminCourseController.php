<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCourseController extends Controller
{
    public function index(): View
    {
        $courses = Course::query()
            ->withCount('classes')
            ->orderBy('name')
            ->get();

        $totalCourses = $courses->count();
        $totalClasses = (int) $courses->sum('classes_count');
        $totalTuition = (int) $courses->sum('price');
        $avgCoursePrice = $totalCourses > 0 ? (int) round($totalTuition / $totalCourses) : 0;

        return view('admin.courses', [
            'courses' => $courses,
            'totalCourses' => $totalCourses,
            'totalClasses' => $totalClasses,
            'totalTuition' => $totalTuition,
            'avgCoursePrice' => $avgCoursePrice,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'price_per_session' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $price = (int) $validated['price'];
        $pricePerSession = isset($validated['price_per_session']) ? (int) $validated['price_per_session'] : $price;

        Course::query()->create([
            'name' => $validated['name'],
            'code' => $this->generateCourseCode($validated['name']),
            'price' => $price,
            'price_per_session' => $pricePerSession,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('Cours créé avec succès.'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'price_per_session' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $price = (int) $validated['price'];
        $pricePerSession = isset($validated['price_per_session']) ? (int) $validated['price_per_session'] : $price;

        $course->update([
            'name' => $validated['name'],
            'price' => $price,
            'price_per_session' => $pricePerSession,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('Cours mis à jour avec succès.'));
    }

    public function destroy(Course $course): RedirectResponse
    {
        // classes.course_id est en ON DELETE CASCADE : supprimer le cours effacerait silencieusement
        // ses groupes, emplois du temps, inscriptions et présences. On bloque donc explicitement.
        $classesCount = $course->classes()->count();

        if ($classesCount > 0) {
            return redirect()
                ->route('admin.courses.index')
                ->with('error', __('Impossible de supprimer ce cours : il est encore utilisé par :count groupe(s). Supprimez ou réaffectez d\'abord ces groupes.', ['count' => $classesCount]));
        }

        // student_tuitions.course_id est en ON DELETE RESTRICT (données financières des élèves).
        $tuitionsCount = $course->studentTuitions()->count();

        if ($tuitionsCount > 0) {
            return redirect()
                ->route('admin.courses.index')
                ->with('error', __('Impossible de supprimer ce cours : il est lié à la scolarité de :count élève(s).', ['count' => $tuitionsCount]));
        }

        DB::transaction(function () use ($course): void {
            // La colonne requested_course_id se trouve sur la table students (et non users).
            // Sa contrainte est en ON DELETE SET NULL : on libère explicitement le « cours demandé »
            // des élèves concernés, sans toucher à leurs fiches.
            $course->requestingStudents()->update(['requested_course_id' => null]);

            $course->delete();
        });

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('Cours supprimé avec succès.'));
    }

    private function generateCourseCode(string $name): string
    {
        $alpha = Str::upper((string) preg_replace('/[^A-Za-z]/', '', $name));
        $prefix = Str::substr($alpha !== '' ? $alpha : 'CRS', 0, 3);

        if (Str::length($prefix) < 3) {
            $prefix = Str::padRight($prefix, 3, 'X');
        }

        $suffix = 1;

        do {
            $candidate = $prefix.str_pad((string) $suffix, 3, '0', STR_PAD_LEFT);
            $suffix++;
        } while (Course::query()->where('code', $candidate)->exists());

        return $candidate;
    }
}
