<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\EmployeePayment;
use App\Models\Excursion;
use App\Models\ExcursionParticipant;
use App\Models\ScheduleException;
use App\Models\TuitionPayment;
use App\Support\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->query('period', 'month');
        $startDate = null;
        $endDate = null;

        if ($period === 'today') {
            $startDate = Carbon::today();
            $endDate = Carbon::today()->endOfDay();
        } elseif ($period === 'month') {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
        } elseif ($period === 'year') {
            $currentMonth = Carbon::now()->month;
            $startYear = $currentMonth >= 9 ? Carbon::now()->year : Carbon::now()->year - 1;
            $startDate = Carbon::create($startYear, 9, 1)->startOfDay();
            $endDate = Carbon::create($startYear + 1, 8, 31)->endOfDay();
        } elseif ($period === 'custom') {
            $startDate = $request->query('start_date') ? Carbon::parse($request->query('start_date'))->startOfDay() : Carbon::now()->startOfMonth();
            $endDate = $request->query('end_date') ? Carbon::parse($request->query('end_date'))->endOfDay() : Carbon::now()->endOfMonth();
        } else {
            $period = 'month';
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
        }

        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        // 1. Recettes scolarité (basées sur paid_on pour rester cohérentes après modification de date)
        $tuitionPayments = TuitionPayment::with('student')
            ->whereDate('paid_on', '>=', $startStr)
            ->whereDate('paid_on', '<=', $endStr)
            ->get();

        $tuitionRecettes = (int) $tuitionPayments->sum('amount');

        // 2. Règlements enseignants
        $employeePayments = EmployeePayment::with('teacher')
            ->where('created_at', '>=', $startDate)
            ->where('created_at', '<=', $endDate)
            ->get();

        $totalReglements = (int) $employeePayments->sum('amount_paid');

        // 3. Excursions (recettes encaissées + charges/dépenses)
        $excursionRecettes = 0;
        $excursionDepenses = 0;
        $excursionJournalItems = collect();

        if (Schema::hasTable('excursions') && Schema::hasTable('excursion_participants')) {
            $excursionParticipants = ExcursionParticipant::with('excursion')
                ->whereHas('excursion')
                ->where(function ($q) use ($startDate, $endDate, $startStr, $endStr): void {
                    $q->where(function ($paidQ) use ($startDate, $endDate): void {
                        $paidQ->whereNotNull('paid_at')
                            ->where('paid_at', '>=', $startDate)
                            ->where('paid_at', '<=', $endDate);
                    })->orWhere(function ($fallbackQ) use ($startStr, $endStr): void {
                        $fallbackQ->whereNull('paid_at')
                            ->whereHas('excursion', fn ($eq) => $eq->whereDate('date', '>=', $startStr)->whereDate('date', '<=', $endStr));
                    });
                })
                ->get();

            foreach ($excursionParticipants as $participant) {
                $paid = $participant->effective_paid_amount;
                if ($paid <= 0) {
                    continue;
                }
                $excursionRecettes += $paid;
                $excursionJournalItems->push([
                    'date' => $participant->paid_at ?? $participant->excursion->date ?? $participant->created_at,
                    'type' => __('Excursion (Encaissement)'),
                    'concerned' => trim($participant->last_name.' '.$participant->first_name).' • '.($participant->excursion?->name ?? ''),
                    'amount' => $paid,
                    'ref' => 'EXC-'.str_pad((string) $participant->id, 5, '0', STR_PAD_LEFT),
                    'is_positive' => true,
                    'manage_url' => $participant->excursion ? route('admin.excursions.show', $participant->excursion) : null,
                ]);
            }

            $periodExcursions = Excursion::query()
                ->whereDate('date', '>=', $startStr)
                ->whereDate('date', '<=', $endStr)
                ->get();

            foreach ($periodExcursions as $exc) {
                $exp = $exc->total_expenses;
                if ($exp <= 0) {
                    continue;
                }
                $excursionDepenses += $exp;
                $excursionJournalItems->push([
                    'date' => $exc->date,
                    'type' => __('Excursion (Charges)'),
                    'concerned' => $exc->name.' ('.$exc->destination.')',
                    'amount' => $exp,
                    'ref' => 'EXP-EXC-'.$exc->id,
                    'is_positive' => false,
                    'manage_url' => route('admin.excursions.show', $exc),
                ]);
            }
        }

        $totalRecettes = $tuitionRecettes + $excursionRecettes;
        $totalDepenses = $totalReglements + $excursionDepenses;
        $beneficeNet = $totalRecettes - $totalDepenses;

        // Créances et Avances globales (2 requêtes SQL agrégées — zéro N+1 sur 500+ élèves)
        $globalBalances = app(AttendanceScheduleService::class)->getGlobalStudentBalancesSummary();
        $creancesCours = $globalBalances['creances_cours'];
        $avancesTresorerie = $globalBalances['avances_tresorerie'];

        // Synthèse par Groupe pour la période (1 requête agrégée + withCount)
        $presentByClassQuery = DB::table('attendance_records')
            ->where('status', 'present')
            ->whereDate('date', '>=', $startStr)
            ->whereDate('date', '<=', $endStr);

        if (Schema::hasTable('schedule_exceptions')) {
            $presentByClassQuery->whereNotExists(function ($sub): void {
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

        $presentCountsByClass = $presentByClassQuery
            ->selectRaw('class_id, COUNT(*) as cnt')
            ->groupBy('class_id')
            ->pluck('cnt', 'class_id');

        $classes = CourseClass::with(['course:id,name,price,price_per_session', 'teacher:id,name,commission_percentage'])
            ->withCount('activeStudents')
            ->get();

        $groupSynthesis = $classes->map(function ($class) use ($presentCountsByClass) {
            $presentCount = (int) ($presentCountsByClass[$class->id] ?? 0);
            $price = (int) ($class->course?->price_per_session ?: $class->course?->price ?: 0);
            $totalGenerated = $presentCount * $price;

            $teacherCommission = (int) ($class->teacher?->commission_percentage ?? 50);
            $teacherPart = (int) round(($totalGenerated * $teacherCommission) / 100);
            $schoolPart = $totalGenerated - $teacherPart;

            return [
                'id' => $class->id,
                'name' => $class->display_name,
                'course' => $class->course->name ?? 'N/A',
                'teacher' => $class->teacher_display_name,
                'students_count' => (int) $class->active_students_count,
                'total_generated' => $totalGenerated,
                'teacher_part' => $teacherPart,
                'school_part' => $schoolPart,
            ];
        });

        // Journal de Caisse unifié (Scolarité + Règlements Profs + Excursions)
        $tuitions = $tuitionPayments->map(function ($t) {
            return [
                'date' => $t->paid_on ?? $t->created_at,
                'type' => __('Encaissement Scolarité'),
                'concerned' => __('Élève').': '.($t->student->name ?? 'N/A'),
                'amount' => $t->amount,
                'ref' => 'REC-STU-'.str_pad((string) $t->id, 5, '0', STR_PAD_LEFT),
                'is_positive' => true,
                'manage_url' => $t->student ? route('admin.students.show', $t->student) : route('admin.payments'),
            ];
        });

        $employees = $employeePayments->map(function ($e) {
            return [
                'date' => $e->created_at,
                'type' => __('Règlement Enseignant'),
                'concerned' => __('Enseignant').': '.($e->teacher->name ?? 'N/A'),
                'amount' => $e->amount_paid,
                'ref' => 'REC-EMP-'.str_pad((string) $e->id, 5, '0', STR_PAD_LEFT),
                'is_positive' => false,
                'manage_url' => $e->teacher ? route('admin.employee-payment.show', $e->teacher) : route('admin.employee-payments.index'),
            ];
        });

        $journal = collect($tuitions)
            ->merge($employees)
            ->merge($excursionJournalItems)
            ->sortByDesc('date')
            ->values();

        return view('admin.accounting.index', compact(
            'totalRecettes',
            'totalReglements',
            'totalDepenses',
            'excursionRecettes',
            'excursionDepenses',
            'beneficeNet',
            'creancesCours',
            'avancesTresorerie',
            'period',
            'startDate',
            'endDate',
            'groupSynthesis',
            'journal'
        ));
    }
}
