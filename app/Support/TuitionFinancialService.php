<?php

namespace App\Support;

use App\Models\ScholarshipActivation;
use App\Models\TuitionPayment;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class TuitionFinancialService
{
    private const SCHOLARSHIP_GRADE_TARGET = 80;

    private const SCHOLARSHIP_MONTHS_WINDOW = 2;

    private const SCHOLARSHIP_MULTI_COURSE_TARGET = 4;

    private ?bool $hasTuitionPaymentsTable = null;

    private ?bool $hasCoursePriceColumn = null;

    private ?bool $hasStudentTuitionsTable = null;

    private ?bool $hasScholarshipActivationsTable = null;

    public function canRecordPayments(): bool
    {
        return $this->hasTuitionPaymentsTable();
    }

    public function hasCoursePricing(): bool
    {
        return $this->hasCoursePriceColumn();
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return Collection<int, array<string, mixed>>
     */
    public function buildSecretaryRows(Collection $students): Collection
    {
        if ($students->isEmpty()) {
            return collect();
        }

        $studentIds = $students->pluck('id')->all();
        $financialsByStudent = app(AttendanceScheduleService::class)->getFinancialsForStudents($studentIds);

        $discountsByStudent = $this->hasScholarshipActivationsTable()
            ? ScholarshipActivation::query()
                ->whereIn('student_id', $studentIds)
                ->selectRaw('student_id, COALESCE(SUM(discount_percent), 0) as total_discount')
                ->groupBy('student_id')
                ->pluck('total_discount', 'student_id')
                ->map(fn ($v): int => min(100, (int) $v))
                ->all()
            : [];

        return $students->map(fn (Student $student): array => $this->buildSecretaryRowForStudent(
            $student,
            $financialsByStudent[$student->id] ?? null,
            $discountsByStudent[$student->id] ?? 0
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function buildStudentPageData(
        Student $student,
        ?string $selectedOfferKey = null,
        bool $includeParentScopedDiscounts = false,
    ): array {
        $summary = $this->summarizeStudent($student, $includeParentScopedDiscounts);
        $scholarshipOffers = $this->buildStudentScholarshipOffers($student, $summary);
        $selectedOffer = collect($scholarshipOffers)->first(function (array $offer) use ($selectedOfferKey): bool {
            if ($selectedOfferKey !== null && $selectedOfferKey !== '') {
                return $offer['key'] === $selectedOfferKey;
            }

            return (bool) ($offer['isActive'] ?? false);
        });

        if (! is_array($selectedOffer)) {
            $selectedOffer = collect($scholarshipOffers)->first();
        }

        return [
            'academicYear' => $summary['academic_year'],
            'ledgerItems' => $summary['ledger_items'],
            'receipts' => $summary['receipts'],
            'totalOutstanding' => $summary['balance'],
            'totalOutstandingBeforeDiscount' => $summary['balance_before_discount'],
            'totalCoursesPrice' => $summary['gross_due'],
            'totalDueAfterDiscount' => $summary['net_due'],
            'totalPaid' => $summary['amount_paid'],
            'totalRemaining' => $summary['balance'],
            'paidPercentage' => $summary['paid_percentage'],
            'discountAmount' => $summary['discount'],
            'scholarshipDiscount' => $summary['discount_percent'],
            'scholarshipOffers' => $scholarshipOffers,
            'selectedScholarshipOffer' => $selectedOffer,
            'activeScholarshipOffer' => collect($scholarshipOffers)->first(fn (array $offer): bool => (bool) ($offer['isActive'] ?? false)),
        ];
    }

    /**
     * @param  array<string, int>|null  $precomputedFinancials
     * @return array<string, mixed>
     */
    private function buildSecretaryRowForStudent(
        Student $student,
        ?array $precomputedFinancials = null,
        ?int $precomputedDiscountPercent = null,
    ): array {
        $summary = $this->summarizeStudent($student, true, $precomputedFinancials, $precomputedDiscountPercent, false);

        return [
            'student' => $student,
            'academic_year' => $summary['academic_year'],
            'gross_due' => $summary['gross_due'],
            'net_due' => $summary['net_due'],
            'selected_course_name' => $summary['selected_course_name'],
            'selected_course_code' => $summary['selected_course_code'],
            'course_price' => $summary['course_price'],
            'amount_paid' => $summary['amount_paid'],
            'balance' => $summary['balance'],
            'advance_amount' => $summary['advance_amount'] ?? 0,
            'balance_before_discount' => $summary['balance_before_discount'],
            'discount' => $summary['discount'],
            'discount_percent' => $summary['discount_percent'],
            'status' => $summary['status'],
            'due_date' => now()->endOfMonth(),
            'last_payment_at' => $summary['last_payment_at'],
            'latest_payment_id' => $precomputedFinancials['latest_payment_id'] ?? $summary['latest_payment_id'] ?? null,
            'enrolled_classes_count' => $summary['enrolled_classes_count'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStudentScholarshipOffers(Student $student, array $summary): array
    {
        $recentWindowStart = now()->subMonths(self::SCHOLARSHIP_MONTHS_WINDOW);
        $academicStat = $this->buildAcademicScholarshipStat($student, $recentWindowStart);
        $multiCourseStat = $this->buildMultiCourseScholarshipStat($student, $summary);
        $activeOfferKeys = $this->studentScholarshipActivations($student)
            ->pluck('offer_key')
            ->map(fn (mixed $key): string => (string) $key)
            ->all();

        return [
            [
                'key' => 'academic_progress_2m',
                'title' => 'Academic Excellence Grant',
                'description' => 'Keep average grade over the last '.self::SCHOLARSHIP_MONTHS_WINDOW.' months at '.self::SCHOLARSHIP_GRADE_TARGET.'/100 or higher.',
                'discountPercent' => 15,
                'targetLabel' => 'Your academic progress',
                'progressPercent' => $academicStat['progressPercent'],
                'remainingText' => $academicStat['remainingText'],
                'isEligible' => $academicStat['isEligible'],
                'isActive' => in_array('academic_progress_2m', $activeOfferKeys, true),
            ],
            [
                'key' => 'multi_course_4_plus',
                'title' => 'Multi Course Commitment',
                'description' => 'Stay enrolled in at least '.self::SCHOLARSHIP_MULTI_COURSE_TARGET.' courses.',
                'discountPercent' => 10,
                'targetLabel' => 'Your enrollment',
                'progressPercent' => $multiCourseStat['progressPercent'],
                'remainingText' => $multiCourseStat['remainingText'],
                'isEligible' => $multiCourseStat['isEligible'],
                'isActive' => in_array('multi_course_4_plus', $activeOfferKeys, true),
            ],
        ];
    }

    /**
     * @param  array<string, int>|null  $precomputedFinancials
     * @return array<string, mixed>
     */
    private function summarizeStudent(
        Student $student,
        bool $includeParentScopedDiscounts = true,
        ?array $precomputedFinancials = null,
        ?int $precomputedDiscountPercent = null,
        bool $includeReceipts = true,
    ): array {
        if ($includeReceipts) {
            $student->loadMissing($this->studentFinancialRelations());
        } else {
            $relations = ['enrolledClasses.course', 'enrolledClasses.teacher'];
            if ($this->hasStudentTuitionsTable()) {
                $relations[] = 'studentTuition.course';
            }
            $student->loadMissing($relations);
        }

        $financials = $precomputedFinancials ?? $student->calculateStudentFinancials();

        $payments = ($includeReceipts && $this->hasTuitionPaymentsTable())
            ? $student->tuitionPaymentsAsStudent
            : collect();
        $amountPaid = $financials['total_paid_amount'];
        $academicYear = $this->academicYearLabel();
        $studentTuition = $this->hasStudentTuitionsTable() ? $student->studentTuition : null;
        $classes = $student->enrolledClasses
            ->filter(fn ($courseClass): bool => $courseClass->course !== null)
            ->sortBy(fn ($courseClass): string => (string) $courseClass->course->name)
            ->values();

        $tuitionEntries = collect();
        $studentTuitionCourseId = null;

        if ($studentTuition !== null) {
            $studentTuitionCourseId = $studentTuition->course_id;

            $tuitionEntries->push([
                'course_id' => $studentTuitionCourseId,
                'name' => (string) ($studentTuition->course?->name ?? 'Selected Course'),
                'code' => $studentTuition->course?->code,
                'price' => max(0, (int) ($studentTuition->course?->price_per_session ?: $studentTuition->course_price ?: 0)),
            ]);
        }

        $classes->each(function ($courseClass) use ($tuitionEntries, $studentTuitionCourseId): void {
            $course = $courseClass->course;

            if ($course === null || $course->id === $studentTuitionCourseId) {
                return;
            }

            $coursePrice = max(0, (int) ($course->price_per_session ?: $course->price ?: 0));

            $tuitionEntries->push([
                'course_id' => $course->id,
                'name' => (string) $course->name,
                'code' => $course->code,
                'price' => $coursePrice,
            ]);
        });

        $tuitionEntries = $tuitionEntries
            ->sortBy(fn (array $entry): string => (string) $entry['name'])
            ->values();

        $grossDue = $financials['total_due_amount'] > 0
            ? $financials['total_due_amount']
            : (int) $tuitionEntries->sum('price');

        if ($grossDue === 0 && $studentTuition !== null) {
            $grossDue = max(0, (int) $studentTuition->course_price);
        }
        $discountPercent = $precomputedDiscountPercent ?? $this->activeDiscountPercentForStudent($student, $includeParentScopedDiscounts);
        $discount = (int) round($grossDue * ($discountPercent / 100));
        $netDue = max($grossDue - $discount, 0);
        $balanceBeforeDiscount = max($grossDue - $amountPaid, 0);
        $balance = max($netDue - $amountPaid, 0);
        $status = $balance === 0 ? 'paid' : 'pending';
        $paidPercentage = $netDue === 0 ? 0 : (int) round(($amountPaid / $netDue) * 100);

        $remainingPaid = $amountPaid;

        $ledgerItems = $tuitionEntries->map(function (array $entry) use (&$remainingPaid, $academicYear, $discountPercent): array {
            $coursePrice = max(0, (int) $entry['price']);
            $discountAmount = (int) round($coursePrice * ($discountPercent / 100));
            $finalAmount = max($coursePrice - $discountAmount, 0);
            $paidForCourse = min($remainingPaid, $finalAmount);
            $remainingPaid = max(0, $remainingPaid - $finalAmount);
            $remainingForCourse = max($finalAmount - $paidForCourse, 0);

            return [
                'name' => (string) $entry['name'],
                'type' => 'Course Fee',
                'period' => $academicYear,
                'amount' => $coursePrice,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'paid' => $paidForCourse,
                'remaining' => $remainingForCourse,
                'status' => $remainingForCourse === 0 ? 'paid' : 'outstanding',
                'icon' => 'course',
            ];
        })->all();
        $selectedCourse = $tuitionEntries->count() === 1 ? $tuitionEntries->first() : null;

        return [
            'academic_year' => $academicYear,
            'gross_due' => $grossDue,
            'discount' => $discount,
            'discount_percent' => $discountPercent,
            'net_due' => $netDue,
            'course_price' => $tuitionEntries->count() === 1
                ? max(0, (int) ($selectedCourse['price'] ?? 0))
                : 0,
            'selected_course_name' => $tuitionEntries->isEmpty()
                ? 'No course selected'
                : ($tuitionEntries->count() === 1
                    ? (string) ($selectedCourse['name'] ?? 'Selected Course')
                    : $tuitionEntries->pluck('name')->implode(', ')),
            'selected_course_code' => $tuitionEntries->count() === 1 ? ($selectedCourse['code'] ?? null) : null,
            'amount_paid' => $amountPaid,
            'balance_before_discount' => $balanceBeforeDiscount,
            'balance' => $balance,
            'advance_amount' => $financials['advance_amount'] ?? 0,
            'paid_percentage' => $paidPercentage,
            'status' => $status,
            'last_payment_at' => $payments->first()?->paid_on,
            'latest_payment_id' => $financials['latest_payment_id'] ?? $payments->first()?->id,
            'enrolled_classes_count' => (int) $tuitionEntries->count(),
            'ledger_items' => $ledgerItems,
            'receipts' => $this->buildReceipts($payments, $discountPercent),
        ];
    }

    private function activeDiscountPercentForStudent(Student $student, bool $includeParentScopedDiscounts = true): int
    {
        return min(100, (int) $this->studentScholarshipActivations($student, $includeParentScopedDiscounts)
            ->sum('discount_percent'));
    }

    /**
     * @return Collection<int, ScholarshipActivation>
     */
    private function studentScholarshipActivations(
        Student $student,
        bool $includeParentScopedDiscounts = false,
    ): Collection {
        if (! $this->hasScholarshipActivationsTable()) {
            return collect();
        }

        return ScholarshipActivation::query()
            ->where('student_id', $student->id)
            ->orderByDesc('activated_at')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAcademicScholarshipStat(Student $student, CarbonInterface $recentWindowStart): array
    {
        return [
            'targetLabel' => $student->name,
            'progressPercent' => 100,
            'remainingText' => 'Eligible now',
            'isEligible' => true,
            'studentId' => $student->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function buildMultiCourseScholarshipStat(Student $student, array $summary): array
    {
        $courseCount = (int) ($summary['enrolled_classes_count'] ?? 0);
        $progressPercent = min(100, (int) round(($courseCount / self::SCHOLARSHIP_MULTI_COURSE_TARGET) * 100));
        $remaining = max(self::SCHOLARSHIP_MULTI_COURSE_TARGET - $courseCount, 0);

        return [
            'targetLabel' => $student->name,
            'progressPercent' => $progressPercent,
            'remainingText' => $remaining === 0
                ? 'Eligible now'
                : $remaining.' more course(s) needed',
            'isEligible' => $remaining === 0,
            'studentId' => $student->id,
        ];
    }

    private function academicYearLabel(): string
    {
        $now = now();
        $startYear = $now->month >= 9 ? $now->year : $now->year - 1;

        return $startYear.'/'.($startYear + 1);
    }

    private function methodLabel(string $method): string
    {
        return match ($method) {
            'bank_transfer' => 'Baridi Mob',
            'card' => 'Card',
            'online' => 'Online',
            default => 'Cash',
        };
    }

    /**
     * @return array<int|string, mixed>
     */
    private function studentFinancialRelations(): array
    {
        $relations = ['enrolledClasses.course'];

        if ($this->hasStudentTuitionsTable()) {
            $relations[] = 'studentTuition.course';
        }

        if ($this->hasTuitionPaymentsTable()) {
            $relations['tuitionPaymentsAsStudent'] = fn ($query) => $query->orderByDesc('paid_on')->orderByDesc('id');
        }

        return $relations;
    }

    private function hasTuitionPaymentsTable(): bool
    {
        return $this->hasTuitionPaymentsTable ??= Schema::hasTable('tuition_payments');
    }

    private function hasCoursePriceColumn(): bool
    {
        return $this->hasCoursePriceColumn ??= Schema::hasTable('courses') && Schema::hasColumn('courses', 'price');
    }

    /**
     * @param  Collection<int, TuitionPayment>  $payments
     * @return array<int, array<string, mixed>>
     */
    private function buildReceipts(Collection $payments, int $discountPercent = 0): array
    {
        return $payments->map(function (TuitionPayment $payment) use ($discountPercent): array {
            $referenceDigits = preg_replace('/\D+/', '', (string) $payment->reference);
            $last4 = null;

            if ((string) $payment->method === 'card' && $referenceDigits !== null && strlen($referenceDigits) >= 4) {
                $last4 = substr($referenceDigits, -4);
            }

            return [
                'payment_id' => $payment->id,
                'invoice' => $payment->reference ?: 'PAY-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
                'amount' => (float) $payment->amount,
                'date' => $payment->paid_on?->format('M d, Y') ?? '-',
                'method' => $this->methodLabel((string) $payment->method),
                'last4' => $last4,
                'discount_applied' => $discountPercent > 0 ? $discountPercent.'%' : 'None',
            ];
        })->all();
    }

    private function hasStudentTuitionsTable(): bool
    {
        return $this->hasStudentTuitionsTable ??= Schema::hasTable('student_tuitions');
    }

    private function hasScholarshipActivationsTable(): bool
    {
        return $this->hasScholarshipActivationsTable ??= Schema::hasTable('scholarship_activations');
    }
}
