<?php

namespace App\Support;

use App\Models\ScheduleException;
use App\Models\Teacher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmployeePaymentService
{
    /**
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     totals: array<string, int>
     * }
     */
    public function overview(string $status, string $search): array
    {
        $employees = Teacher::query()
            ->with(['employeePayment'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($innerQuery) use ($search): void {
                    $innerQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->get();

        $teacherIds = $employees->pluck('id')->all();
        $financialsByTeacher = $this->computeBulkFinancials($employees, $teacherIds);

        $rows = $employees
            ->map(fn (Teacher $employee): array => $this->employeeRow($employee, $financialsByTeacher[$employee->id] ?? null))
            ->when($status !== 'all', fn (Collection $rows): Collection => $rows->where('status', $status)->values())
            ->values();

        return [
            'rows' => $rows,
            'totals' => [
                'total_employees' => $rows->count(),
                'total_salaries' => (int) $rows->sum('expected_salary'),
                'total_paid' => (int) $rows->sum('amount_paid'),
                'total_remaining' => (int) $rows->sum('remaining'),
                'count_paid' => $rows->where('status', 'paid')->count(),
                'count_unpaid' => $rows->where('status', 'unpaid')->count(),
                'count_partial' => $rows->where('status', 'partial')->count(),
                'count_pending' => $rows->where('status', 'pending')->count(),
            ],
        ];
    }

    /**
     * Calcul agrégé en 2 requêtes SQL pour tous les enseignants (zéro N+1, préserve commission_percentage ?? 50).
     *
     * @param  Collection<int, Teacher>  $employees
     * @param  array<int, int>  $teacherIds
     * @return array<int, array<string, int>>
     */
    private function computeBulkFinancials(Collection $employees, array $teacherIds): array
    {
        if ($teacherIds === []) {
            return [];
        }

        $attendanceQuery = DB::table('attendance_records')
            ->join('classes', 'classes.id', '=', 'attendance_records.class_id')
            ->leftJoin('courses', 'courses.id', '=', 'classes.course_id')
            ->whereIn('classes.teacher_id', $teacherIds)
            ->where('attendance_records.status', 'present');

        if (Schema::hasTable('schedule_exceptions')) {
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

        $attendanceByTeacher = $attendanceQuery
            ->selectRaw('classes.teacher_id, COUNT(*) as total_sessions, COALESCE(SUM(COALESCE(courses.price_per_session, 0)), 0) as total_revenue')
            ->groupBy('classes.teacher_id')
            ->get()
            ->keyBy('teacher_id');

        $paidByTeacher = DB::table('employee_payments')
            ->whereIn('employee_id', $teacherIds)
            ->selectRaw('employee_id, COALESCE(SUM(amount_paid), 0) as amount_paid, MAX(id) as latest_payment_id')
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $map = [];
        foreach ($employees as $teacher) {
            $att = $attendanceByTeacher->get($teacher->id);
            $pay = $paidByTeacher->get($teacher->id);
            $totalSessions = (int) ($att->total_sessions ?? 0);
            $totalRevenue = (int) ($att->total_revenue ?? 0);
            $percentage = (int) ($teacher->commission_percentage ?? 50);
            $expectedSalary = (int) round(($totalRevenue * $percentage) / 100);
            $amountPaid = (int) ($pay->amount_paid ?? 0);
            $latestPaymentId = $pay && $pay->latest_payment_id ? (int) $pay->latest_payment_id : null;

            $map[$teacher->id] = [
                'total_sessions' => $totalSessions,
                'total_revenue' => $totalRevenue,
                'commission_percentage' => $percentage,
                'expected_salary' => $expectedSalary,
                'amount_paid' => $amountPaid,
                'remaining' => max(0, $expectedSalary - $amountPaid),
                'latest_payment_id' => $latestPaymentId,
            ];
        }

        return $map;
    }

    /**
     * @param  array<string, int>|null  $precomputedFinancials
     * @return array<string, mixed>
     */
    public function employeeRow(Teacher $employee, ?array $precomputedFinancials = null): array
    {
        $financials = $precomputedFinancials ?? $employee->calculateFinancials();
        $expectedSalary = $financials['expected_salary'];
        $amountPaid = $financials['amount_paid'];
        $remaining = $financials['remaining'];

        return [
            'employee' => $employee,
            'role' => 'Enseignant',
            'total_sessions' => $financials['total_sessions'],
            'total_revenue' => $financials['total_revenue'],
            'commission_percentage' => $financials['commission_percentage'],
            'expected_salary' => $expectedSalary,
            'amount_paid' => $amountPaid,
            'remaining' => $remaining,
            'status' => $this->statusFor($expectedSalary, $amountPaid),
            'latest_payment_id' => $financials['latest_payment_id'] ?? $employee->employeePayment?->id,
            'notes' => $employee->employeePayment?->notes,
            'updated_at' => $employee->employeePayment?->updated_at,
        ];
    }

    private function statusFor(int $expectedSalary, int $amountPaid): string
    {
        if ($expectedSalary <= 0) {
            return 'pending';
        }

        if ($amountPaid <= 0) {
            return 'unpaid';
        }

        if ($amountPaid >= $expectedSalary) {
            return 'paid';
        }

        return 'partial';
    }
}
