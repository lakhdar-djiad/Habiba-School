<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\ScholarshipActivation;
use App\Models\Student;
use App\Models\StudentTuition;
use App\Models\Teacher;
use App\Models\TuitionPayment;
use App\Support\AttendanceScheduleService;
use App\Support\PaymentReceiptPdf;
use App\Support\RoleNotificationService;
use App\Support\TuitionFinancialService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SecretaryOperationsController extends Controller
{
    protected TuitionFinancialService $tuitionFinancialService;
    protected PaymentReceiptPdf $paymentReceiptPdf;
    protected RoleNotificationService $roleNotificationService;

    public function __construct(
        TuitionFinancialService $tuitionFinancialService,
        PaymentReceiptPdf $paymentReceiptPdf,
        RoleNotificationService $roleNotificationService
    ) {
        $this->tuitionFinancialService = $tuitionFinancialService;
        $this->paymentReceiptPdf = $paymentReceiptPdf;
        $this->roleNotificationService = $roleNotificationService;
    }

    public function registrations(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $registrations = Student::query()
            ->where('status', 'pending')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                      ->orWhere('email', 'like', '%'.$search.'%');
            })
            ->orderByDesc('created_at')
            ->paginate(15);

        $courses = Course::orderBy('name')->get();

        return view('admin.registrations', [
            'registrations' => $registrations,
            'courses' => $courses,
            'search' => $search,
            'pendingCount' => Student::query()->where('status', 'pending')->count(),
        ]);
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:students'],
            'phone' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'requested_course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        Student::create(array_merge($validated, ['status' => 'pending']));

        return redirect()->back()->with('success', 'Prospective registration added successfully.');
    }

    public function payments(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $students = Student::query()
            ->with($this->studentPaymentRelations(false))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->get();

        $allPaymentRows = $this->tuitionFinancialService->buildSecretaryRows($students);

        if (in_array($status, ['paid', 'pending'], true)) {
            $allPaymentRows = $allPaymentRows->where('status', $status)->values();
        }

        $allPaymentRows = $allPaymentRows->sortBy(function (array $payment): string {
            $statusRank = ($payment['status'] ?? 'pending') === 'paid' ? '0' : '1';
            $studentName = strtolower((string) ($payment['student']?->name ?? ''));

            return $statusRank.'|'.$studentName;
        })->values();

        // Pagination du tableau principal (25/page) pour garder un DOM ultra-léger avec 500+ élèves
        $perPage = 25;
        $currentPage = max(1, $request->integer('students_page', 1));
        $payments = new LengthAwarePaginator(
            $allPaymentRows->forPage($currentPage, $perPage)->values(),
            $allPaymentRows->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'pageName' => 'students_page',
                'query' => $request->query(),
            ]
        );

        $recentPayments = TuitionPayment::query()
            ->with([
                'student:id,name,email,sessions_left',
                'courseClass.course:id,name,price,price_per_session',
                'courseClass.teacher:id,name',
                'recorder:id,name',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->whereHas('student', fn ($sq) => $sq->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                        ->orWhere('reference', 'like', '%'.$search.'%')
                        ->orWhere('notes', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'history_page')
            ->withQueryString();

        $studentFinancialsMap = $allPaymentRows->mapWithKeys(fn (array $row): array => [
            $row['student']->id => [
                'total_due' => (int) ($row['net_due'] ?? 0),
                'total_paid' => (int) ($row['amount_paid'] ?? 0),
                'remaining' => (int) ($row['balance'] ?? 0),
                'advance' => (int) ($row['advance_amount'] ?? 0),
            ],
        ]);

        $allClasses = CourseClass::query()
            ->with(['course:id,name,price,price_per_session', 'teacher:id,name'])
            ->get()
            ->sortBy(fn (CourseClass $c): string => mb_strtolower($c->display_name))
            ->values();

        return view('admin.payments', [
            'payments' => $payments,
            'recentPayments' => $recentPayments,
            'studentFinancialsMap' => $studentFinancialsMap,
            'allClasses' => $allClasses,
            'totalStudents' => $allPaymentRows->count(),
            'totalEstimatedRevenue' => (int) $allPaymentRows->sum('net_due'),
            'totalCollected' => (int) $allPaymentRows->sum('amount_paid'),
            'totalOutstanding' => (int) $allPaymentRows->sum('balance'),
            'pendingCount' => (int) $allPaymentRows->where('status', 'pending')->count(),
            'paidCount' => (int) $allPaymentRows->where('status', 'paid')->count(),
            'status' => $status,
            'search' => $search,
            'methods' => [
                'cash' => 'Cash',
                'bank_transfer' => 'Baridi Mob',
                'card' => 'Card',
            ],
            'paymentsEnabled' => $this->tuitionFinancialService->canRecordPayments(),
            'coursePricingEnabled' => $this->tuitionFinancialService->hasCoursePricing(),
        ]);
    }

    public function storePayment(Request $request): Response|JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'paid_on' => ['nullable', 'date'],
            'method' => ['nullable', Rule::in(['cash', 'bank_transfer', 'card'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'sessions_purchased' => ['nullable', 'integer', 'min:0', 'max:500'],
            'end_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'months' => ['nullable', 'integer', 'min:1', 'max:6'],
            'view_date' => ['nullable', 'date'],
        ]);

        $method = $validated['method'] ?? 'cash';
        $amount = (int) $validated['amount'];

        $selectedClass = CourseClass::with('course:id,name,code,price,price_per_session')
            ->findOrFail((int) $validated['class_id']);
        $unitPrice = (int) ($selectedClass->course?->price_per_session ?: $selectedClass->course?->price ?: 0);

        if (array_key_exists('sessions_purchased', $validated) && $validated['sessions_purchased'] !== null) {
            $sessionsPurchased = (int) $validated['sessions_purchased'];
        } else {
            $sessionsPurchased = $unitPrice > 0 ? intdiv($amount, $unitPrice) : 0;
        }

        $payment = DB::transaction(function () use ($validated, $request, $method, $amount, $sessionsPurchased): TuitionPayment {
            /** @var Student $student */
            $student = Student::query()->lockForUpdate()->findOrFail((int) $validated['student_id']);

            $payment = TuitionPayment::create([
                'student_id' => $student->id,
                'class_id' => $validated['class_id'],
                'recorded_by' => $request->user()?->id,
                'amount' => $amount,
                'paid_on' => $validated['paid_on'] ?? now()->toDateString(),
                'method' => $method,
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'sessions_purchased' => $sessionsPurchased,
            ]);

            if ($sessionsPurchased > 0) {
                $student->increment('sessions_left', $sessionsPurchased);
            }

            return $payment;
        });

        $student = Student::findOrFail((int) $validated['student_id']);

        $this->roleNotificationService->notifyTuitionPaymentRecorded($payment, $request->user());

        $ticketUrl = route('admin.payments.ticket', ['payment' => $payment->id, 'autoprint' => 0]);

        if ($request->expectsJson()) {
            $class = CourseClass::with(['course:id,name,code,price,price_per_session', 'teacher:id,name', 'schedules.room:id,name'])
                ->findOrFail((int) $validated['class_id']);
            $viewDate = ! empty($validated['view_date'])
                ? Carbon::parse($validated['view_date'])->startOfDay()
                : Carbon::instance(now())->startOfDay();
            $refresh = app(AttendanceScheduleService::class)->refreshStudentRowForClass(
                class: $class,
                student: $student,
                referenceDate: $viewDate,
                endMonth: $validated['end_month'] ?? null,
                monthsCount: (int) ($validated['months'] ?? 3),
            );

            $student->load($this->studentPaymentRelations(false));
            $studentRowData = $this->tuitionFinancialService->buildSecretaryRows(collect([$student]))->first();

            $kpis = null;
            if ($request->boolean('include_kpis')) {
                $statusFilter = (string) $request->input('filter_status', '');
                $searchFilter = trim((string) $request->input('filter_search', ''));
                $allStudents = Student::query()
                    ->with($this->studentPaymentRelations(false))
                    ->when($searchFilter !== '', function ($query) use ($searchFilter): void {
                        $query->where(function ($sub) use ($searchFilter): void {
                            $sub->where('name', 'like', '%'.$searchFilter.'%')
                                ->orWhere('email', 'like', '%'.$searchFilter.'%')
                                ->orWhere('phone', 'like', '%'.$searchFilter.'%');
                        });
                    })
                    ->get();
                $allRows = $this->tuitionFinancialService->buildSecretaryRows($allStudents);
                if (in_array($statusFilter, ['paid', 'pending'], true)) {
                    $allRows = $allRows->where('status', $statusFilter)->values();
                }

                $kpis = [
                    'total_students' => $allRows->count(),
                    'total_estimated_revenue' => (int) $allRows->sum('net_due'),
                    'total_collected' => (int) $allRows->sum('amount_paid'),
                    'total_outstanding' => (int) $allRows->sum('balance'),
                    'paid_count' => (int) $allRows->where('status', 'paid')->count(),
                    'pending_count' => (int) $allRows->where('status', 'pending')->count(),
                    'total_recent_payments' => TuitionPayment::query()->count(),
                ];
            }

            $paidDateStr = $payment->paid_on ? $payment->paid_on->format('Y-m-d') : now()->toDateString();
            $paidDateDisplay = $payment->paid_on ? $payment->paid_on->format('d/m/Y') : now()->format('d/m/Y');

            return response()->json([
                'success' => true,
                'payment_id' => $payment->id,
                'ticket_url' => $ticketUrl,
                'student_id' => $student->id,
                'class_id' => $class->id,
                'sessions_left' => $refresh['sessions_left'],
                'financials' => $refresh['financials'],
                'paid_in_class' => $refresh['paid_in_class'],
                'unpaid_in_class' => $refresh['unpaid_in_class'],
                'cells' => $refresh['cells'],
                'student_row' => $studentRowData ? [
                    'net_due' => (int) ($studentRowData['net_due'] ?? $studentRowData['course_price'] ?? 0),
                    'amount_paid' => (int) ($studentRowData['amount_paid'] ?? 0),
                    'balance' => (int) ($studentRowData['balance'] ?? 0),
                    'advance_amount' => (int) ($studentRowData['advance_amount'] ?? 0),
                    'status' => (string) ($studentRowData['status'] ?? 'pending'),
                ] : null,
                'history_entry' => [
                    'id' => $payment->id,
                    'receipt_code' => 'REC-STU-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT),
                    'paid_on' => $paidDateStr,
                    'paid_on_display' => $paidDateDisplay,
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_show_url' => route('admin.students.show', $student),
                    'class_id' => $class->id,
                    'group_name' => $class->display_name,
                    'amount' => (int) $payment->amount,
                    'sessions_purchased' => (int) $payment->sessions_purchased,
                    'method' => (string) $payment->method,
                    'method_label' => __('Espèces'),
                    'reference' => $payment->reference ?? '',
                    'notes' => $payment->notes ?? '',
                    'ticket_url' => $ticketUrl,
                    'student_due' => (int) ($studentRowData['net_due'] ?? $refresh['financials']['total_due_amount'] ?? 0),
                    'student_paid' => (int) ($studentRowData['amount_paid'] ?? $refresh['financials']['total_paid_amount'] ?? 0),
                ],
                'kpis' => $kpis,
                'message' => __('Paiement enregistré avec succès ✓'),
            ], 201);
        }

        $payment->loadMissing('student.enrolledClasses.course');

        if ($request->query('format') === 'pdf') {
            $pdf = $this->paymentReceiptPdf->render(
                student: $student,
                payment: $payment,
                financialSummary: $this->tuitionFinancialService->buildStudentPageData($student, null, true),
            );

            $receiptIdentifier = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($payment->reference ?: $payment->id));
            $filename = 'payment-receipt-'.$receiptIdentifier.'.pdf';

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
            ]);
        }

        return redirect()
            ->route('admin.payments')
            ->with('success', __('Paiement enregistré avec succès ✓'));
    }

    public function updatePayment(Request $request, TuitionPayment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'sessions_purchased' => ['nullable', 'integer', 'min:0', 'max:500'],
            'paid_on' => ['required', 'date'],
            'method' => ['nullable', Rule::in(['cash', 'bank_transfer', 'card'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $resolvedClassId = ($validated['class_id'] ?? null) !== '' ? ($validated['class_id'] ?? null) : null;
        $newAmount = (int) $validated['amount'];

        if (array_key_exists('sessions_purchased', $validated) && $validated['sessions_purchased'] !== null) {
            $computedSessions = (int) $validated['sessions_purchased'];
        } else {
            $unitPrice = 0;
            if ($resolvedClassId !== null) {
                $cls = CourseClass::with('course:id,price,price_per_session')->find((int) $resolvedClassId);
                $unitPrice = (int) ($cls?->course?->price_per_session ?: $cls?->course?->price ?: 0);
            }
            $computedSessions = $unitPrice > 0 ? intdiv($newAmount, $unitPrice) : 0;
        }

        DB::transaction(function () use ($payment, $validated, $resolvedClassId, $newAmount, $computedSessions): void {
            /** @var TuitionPayment $lockedPayment */
            $lockedPayment = TuitionPayment::query()->lockForUpdate()->findOrFail($payment->id);
            /** @var Student|null $lockedStudent */
            $lockedStudent = Student::query()->lockForUpdate()->find($lockedPayment->student_id);

            $oldSessions = (int) $lockedPayment->sessions_purchased;
            $newSessions = $computedSessions;
            $delta = $newSessions - $oldSessions;

            $lockedPayment->update([
                'class_id' => $resolvedClassId,
                'amount' => $newAmount,
                'sessions_purchased' => $newSessions,
                'paid_on' => $validated['paid_on'],
                'method' => $validated['method'] ?? ($lockedPayment->method ?: 'cash'),
                'reference' => isset($validated['reference']) && trim((string) $validated['reference']) !== '' ? trim((string) $validated['reference']) : null,
                'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
            ]);

            if ($lockedStudent !== null && $delta !== 0) {
                $lockedStudent->sessions_left = max(0, (int) $lockedStudent->sessions_left + $delta);
                $lockedStudent->save();
            }
        });

        return redirect()->back()->with('success', __('Paiement modifié avec succès. Le solde de l\'élève et le suivi des séances ont été mis à jour.'));
    }

    public function destroyPayment(TuitionPayment $payment): RedirectResponse
    {
        DB::transaction(function () use ($payment): void {
            /** @var TuitionPayment $lockedPayment */
            $lockedPayment = TuitionPayment::query()->lockForUpdate()->findOrFail($payment->id);
            /** @var Student|null $lockedStudent */
            $lockedStudent = Student::query()->lockForUpdate()->find($lockedPayment->student_id);

            if ($lockedStudent !== null && (int) $lockedPayment->sessions_purchased > 0) {
                $lockedStudent->sessions_left = max(0, (int) $lockedStudent->sessions_left - (int) $lockedPayment->sessions_purchased);
                $lockedStudent->save();
            }

            $lockedPayment->delete();
        });

        return redirect()->back()->with('success', __('Paiement supprimé. Le solde de l\'élève et la comptabilité ont été recalculés.'));
    }

    private function studentPaymentRelations(bool $withPayments = true): array
    {
        $relations = ['enrolledClasses.course:id,name,code,price,price_per_session', 'enrolledClasses.teacher:id,name'];

        if (Schema::hasTable('student_tuitions')) {
            $relations[] = 'studentTuition.course:id,name,code,price,price_per_session';
        }

        if ($withPayments && Schema::hasTable('tuition_payments')) {
            $relations['tuitionPaymentsAsStudent'] = fn ($query) => $query->orderByDesc('paid_on')->orderByDesc('id');
        }

        return $relations;
    }

    public function groups(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $day = strtolower((string) $request->query('day', ''));
        $teacherId = (string) $request->query('teacher_id', '');
        $courseId = (string) $request->query('course_id', '');

        $dayMap = [
            'lundi' => 'monday', 'mardi' => 'tuesday', 'mercredi' => 'wednesday',
            'jeudi' => 'thursday', 'vendredi' => 'friday', 'samedi' => 'saturday', 'dimanche' => 'sunday',
        ];
        $validDays = array_merge(array_keys($dayMap), array_values($dayMap));
        $day = in_array($day, $validDays, true) ? ($dayMap[$day] ?? $day) : '';

        $groups = CourseClass::query()
            ->with(['course', 'teacher', 'students', 'schedules.room'])
            ->withCount(['activeStudents', 'stoppedStudents'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('course', function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%');
                });
            })
            ->when($day !== '', function ($query) use ($day): void {
                $query->whereHas('schedules', function ($q) use ($day): void {
                    $q->where('day_of_week', $day);
                });
            })
            ->when($teacherId !== '' && $teacherId !== 'unassigned', function ($query) use ($teacherId): void {
                $query->where('teacher_id', (int) $teacherId);
            })
            ->when($teacherId === 'unassigned', function ($query): void {
                $query->whereNull('teacher_id');
            })
            ->when($courseId !== '', function ($query) use ($courseId): void {
                $query->where('course_id', (int) $courseId);
            })
            ->orderBy('id', 'desc')
            ->paginate(15);

        $courses = Course::orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();
        $rooms = Room::orderBy('name')->get(['id', 'name']);
        $allGroupsForSchedule = CourseClass::query()
            ->with(['course:id,name,code', 'teacher:id,name'])
            ->get()
            ->sortBy(fn (CourseClass $c): string => mb_strtolower($c->display_name))
            ->values();

        return view('admin.groups', [
            'groups' => $groups,
            'allGroupsForSchedule' => $allGroupsForSchedule,
            'courses' => $courses,
            'teachers' => $teachers,
            'rooms' => $rooms,
            'search' => $search,
            'day' => $day,
            'teacherId' => $teacherId,
            'courseId' => $courseId,
        ]);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
        ]);

        $course = \App\Models\Course::findOrFail($validated['course_id']);
        $count = \App\Models\CourseClass::where('course_id', $course->id)->count() + 1;
        $validated['name'] = $course->name . ' ' . $count;

        $group = CourseClass::create($validated);

        if ($group->teacher_id) {
            $this->roleNotificationService->notifyTeacherAssignedToGroup($group, null, $request->user());
        }

        $group->load(['course', 'teacher']);

        return redirect()->back()
            ->with('success', 'Groupe créé avec succès ! Vous pouvez maintenant lui ajouter un créneau horaire.')
            ->with('new_group_id', $group->id)
            ->with('new_group_label', $group->display_name);
    }

    public function updateGroup(Request $request, CourseClass $group): RedirectResponse
    {
        $dayMap = [
            'lundi' => 'monday', 'mardi' => 'tuesday', 'mercredi' => 'wednesday',
            'jeudi' => 'thursday', 'vendredi' => 'friday', 'samedi' => 'saturday', 'dimanche' => 'sunday',
        ];

        $rawSchedules = $request->input('schedules');
        if (is_array($rawSchedules)) {
            $normalizedSchedules = [];
            foreach ($rawSchedules as $idx => $slot) {
                if (! is_array($slot)) {
                    continue;
                }
                $day = strtolower(trim((string) ($slot['day_of_week'] ?? '')));
                $day = $day === '' ? null : ($dayMap[$day] ?? $day);
                $start = trim((string) ($slot['start_time'] ?? ''));
                $end = trim((string) ($slot['end_time'] ?? ''));
                $roomId = trim((string) ($slot['room_id'] ?? ''));

                $normalizedSchedules[$idx] = [
                    'id' => ! empty($slot['id']) ? (int) $slot['id'] : null,
                    'day_of_week' => $day,
                    'start_time' => $start !== '' ? substr($start, 0, 5) : null,
                    'end_time' => $end !== '' ? substr($end, 0, 5) : null,
                    'room_id' => $roomId !== '' ? (int) $roomId : null,
                ];
            }
            $request->merge(['schedules' => $normalizedSchedules]);
        }

        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'schedules_submitted' => ['nullable', 'boolean'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.id' => ['nullable', 'integer'],
            'schedules.*.day_of_week' => ['nullable', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'schedules.*.start_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.end_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);

        $oldTeacherId = $group->teacher_id;

        DB::transaction(function () use ($group, $validated, $request): void {
            $group->update([
                'course_id' => $validated['course_id'],
                'teacher_id' => $validated['teacher_id'] ?? null,
                'capacity' => $validated['capacity'],
            ]);

            if (! $request->boolean('schedules_submitted')) {
                return;
            }

            $submittedSlots = $validated['schedules'] ?? [];
            $keptIds = [];

            foreach ($submittedSlots as $slot) {
                $hasAnyValue = ! empty($slot['day_of_week'])
                    || ! empty($slot['start_time'])
                    || ! empty($slot['end_time'])
                    || ! empty($slot['room_id']);

                if (! $hasAnyValue) {
                    continue;
                }

                $payload = [
                    'day_of_week' => $slot['day_of_week'] ?? null,
                    'start_time' => $slot['start_time'] ?? null,
                    'end_time' => $slot['end_time'] ?? null,
                    'room_id' => $slot['room_id'] ?? null,
                ];

                if (! empty($slot['id'])) {
                    $existing = Schedule::query()
                        ->where('id', (int) $slot['id'])
                        ->where('class_id', $group->id)
                        ->first();

                    if ($existing) {
                        $existing->update($payload);
                        $keptIds[] = $existing->id;
                        continue;
                    }
                }

                $created = $group->schedules()->create($payload);
                $keptIds[] = $created->id;
            }

            // Supprime uniquement les créneaux retirés dans la modale
            $group->schedules()
                ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
                ->delete();
        });

        $this->roleNotificationService->notifyTeacherAssignedToGroup($group, $oldTeacherId, $request->user());

        return redirect()->back()->with('success', __('Groupe et créneaux mis à jour avec succès.'));
    }

    public function destroyGroup(CourseClass $group): RedirectResponse
    {
        DB::transaction(function () use ($group): void {
            $group->delete();
        });

        return redirect()->back()->with('success', __('Groupe supprimé avec succès.'));
    }

    public function enrollStudent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
        ]);

        $group = CourseClass::findOrFail($validated['class_id']);
        $student = Student::findOrFail($validated['student_id']);

        $existing = DB::table('class_student')
            ->where('class_id', $group->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing && ($existing->status ?? CourseClass::ENROLLMENT_ACTIVE) !== CourseClass::ENROLLMENT_STOPPED) {
            return redirect()->back()->with('error', __('Cet élève est déjà inscrit dans ce groupe.'));
        }

        if ($group->activeStudents()->count() >= $group->capacity) {
            return redirect()->back()->with('error', __('Capacité maximale du groupe atteinte.'));
        }

        if ($existing) {
            DB::transaction(function () use ($group, $student): void {
                DB::table('class_student')
                    ->where('class_id', $group->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->update([
                        'status' => CourseClass::ENROLLMENT_ACTIVE,
                        'stopped_at' => null,
                        'updated_at' => now(),
                    ]);
            });

            return redirect()->back()->with('success', __('Élève réactivé dans ce groupe avec succès.'));
        }

        $group->students()->attach($student->id, [
            'enrolled_at' => now(),
            'status' => CourseClass::ENROLLMENT_ACTIVE,
            'stopped_at' => null,
        ]);

        // Create tuition billing record if student_tuitions table exists
        if (Schema::hasTable('student_tuitions') && ! StudentTuition::where('student_id', $student->id)->where('course_id', $group->course_id)->exists()) {
            StudentTuition::create([
                'student_id' => $student->id,
                'course_id' => $group->course_id,
                'course_price' => $group->course->price ?? 0,
            ]);
        }

        $this->roleNotificationService->notifyStudentGroupEnrollmentChanged($group, $student, $request->user(), 'enrolled');

        return redirect()->back()->with('success', __('Élève inscrit au groupe avec succès.'));
    }

    public function updateEnrollmentStatus(
        Request $request,
        CourseClass $group,
        Student $student,
        AttendanceScheduleService $attendanceService
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in([CourseClass::ENROLLMENT_ACTIVE, CourseClass::ENROLLMENT_STOPPED])],
            'view_date' => ['nullable', 'date'],
            'selected_class_id' => ['nullable', 'integer'],
            'end_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $targetStatus = $validated['status'];

        DB::transaction(function () use ($group, $student, $targetStatus): void {
            $pivot = DB::table('class_student')
                ->where('class_id', $group->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (! $pivot) {
                throw ValidationException::withMessages([
                    'student_id' => __('Cet élève n\'est pas inscrit dans ce groupe.'),
                ]);
            }

            DB::table('class_student')
                ->where('class_id', $group->id)
                ->where('student_id', $student->id)
                ->update([
                    'status' => $targetStatus,
                    'stopped_at' => $targetStatus === CourseClass::ENROLLMENT_STOPPED ? now() : null,
                    'updated_at' => now(),
                ]);
        });

        $message = $targetStatus === CourseClass::ENROLLMENT_STOPPED
            ? __('Élève marqué comme arrêté dans ce groupe.')
            : __('Élève réactivé dans ce groupe avec succès.');

        if ($request->expectsJson()) {
            $viewDate = ! empty($validated['view_date'])
                ? Carbon::parse($validated['view_date'])->startOfDay()
                : Carbon::instance(now())->startOfDay();
            $selectedClassId = (int) ($validated['selected_class_id'] ?? $group->id);

            return response()->json([
                'success' => true,
                'status' => $targetStatus,
                'message' => $message,
                'payload' => $attendanceService->buildAttendancePagePayload(
                    date: $viewDate,
                    selectedClassId: $selectedClassId > 0 ? $selectedClassId : $group->id,
                    endMonth: $validated['end_month'] ?? null,
                ),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function removeStudentFromGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
        ]);

        $group = CourseClass::findOrFail($validated['class_id']);
        $student = Student::findOrFail($validated['student_id']);

        $group->students()->detach($student->id);

        $this->roleNotificationService->notifyStudentGroupEnrollmentChanged($group, $student, $request->user(), 'removed');

        return redirect()->back()->with('success', 'Student removed from group successfully.');
    }

    public function searchStudents(Request $request)
    {
        $query = $request->query('query', '');

        $students = Student::query()
            ->when($query !== '', function ($q) use ($query) {
                $q->where('name', 'like', '%'.$query.'%')
                  ->orWhere('email', 'like', '%'.$query.'%');
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'email']);

        return response()->json($students);
    }

    public function searchTeachers(Request $request)
    {
        $query = $request->query('query', '');

        $teachers = Teacher::query()
            ->when($query !== '', function ($q) use ($query) {
                $q->where('name', 'like', '%'.$query.'%')
                  ->orWhere('email', 'like', '%'.$query.'%');
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'email']);

        return response()->json($teachers);
    }

    public function accounts(Request $request, AttendanceScheduleService $attendanceService): View
    {
        $search = trim((string) $request->query('search', ''));

        $students = Student::query()
            ->with(['enrolledClasses.course:id,name', 'enrolledClasses.teacher:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $studentFinancials = $attendanceService->getFinancialsForStudents($students->getCollection()->pluck('id'));

        $availableGroups = CourseClass::with(['course:id,name', 'teacher:id,name'])
            ->get()
            ->sortBy(fn (CourseClass $c): string => mb_strtolower($c->display_name))
            ->values();

        return view('admin.students', [
            'students' => $students,
            'studentFinancials' => $studentFinancials,
            'search' => $search,
            'availableGroups' => $availableGroups,
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:students,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['required', 'date'],
            'sessions_left' => ['nullable', 'integer', 'min:0'],
            'group_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        if (empty($validated['email'])) {
            $validated['email'] = 'eleve_'.time().'_'.Str::random(5).'@habibaschool.com';
        }

        $validated['sessions_left'] = $validated['sessions_left'] ?? 0;

        $student = Student::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'date_of_birth' => $validated['date_of_birth'],
            'sessions_left' => $validated['sessions_left'],
        ]);

        if (!empty($validated['group_id'])) {
            $student->enrolledClasses()->syncWithoutDetaching([
                $validated['group_id'] => ['enrolled_at' => now()]
            ]);
        }

        return redirect()->route('admin.students.index')->with('success', 'Élève ajouté avec succès.');
    }

    public function updateAccount(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('students')->ignore($student->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'sessions_left' => ['required', 'integer', 'min:0'],
        ]);

        if (empty($validated['email'])) {
            unset($validated['email']); // Si l'email est vide, on garde l'ancien (souvent généré auto)
        }

        $student->update($validated);

        return redirect()->back()->with('success', 'Profil de l\'élève mis à jour avec succès.');
    }

    public function destroyAccount(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student): void {
            $student->delete();
        });

        return redirect()->back()->with('success', __('Fiche de l\'élève supprimée avec succès.'));
    }

    public function showAccount(Student $student): View
    {
        $financials = $student->calculateStudentFinancials();
        $attendanceRecords = AttendanceRecord::with(['courseClass.course', 'courseClass.teacher'])
            ->where('student_id', $student->id)
            ->orderBy('date', 'desc')
            ->paginate(15);

        $tuitionPayments = TuitionPayment::with(['courseClass.course', 'courseClass.teacher'])
            ->where('student_id', $student->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $enrolledClasses = $student->enrolledClasses()->with(['course', 'teacher'])->get();
        $allClasses = CourseClass::query()
            ->with(['course:id,name,price,price_per_session', 'teacher:id,name'])
            ->get()
            ->sortBy(fn (CourseClass $c): string => mb_strtolower($c->display_name))
            ->values();

        return view('admin.students.show', [
            'student' => $student,
            'financials' => $financials,
            'attendanceRecords' => $attendanceRecords,
            'tuitionPayments' => $tuitionPayments,
            'enrolledClasses' => $enrolledClasses,
            'allClasses' => $allClasses,
        ]);
    }

    public function printAccount(Student $student): View
    {
        $financials = $student->calculateStudentFinancials();
        $attendanceRecords = AttendanceRecord::with(['courseClass.course', 'courseClass.teacher'])
            ->where('student_id', $student->id)
            ->orderBy('date', 'desc')
            ->get();

        $tuitionPayments = TuitionPayment::with(['courseClass.course', 'courseClass.teacher'])
            ->where('student_id', $student->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $enrolledClasses = $student->enrolledClasses()->with(['course', 'teacher'])->get();

        return view('admin.students.print-a4', [
            'student' => $student,
            'financials' => $financials,
            'attendanceRecords' => $attendanceRecords,
            'tuitionPayments' => $tuitionPayments,
            'enrolledClasses' => $enrolledClasses,
        ]);
    }

    public function paymentTicket(TuitionPayment $payment): View
    {
        $payment->load('student.enrolledClasses.course', 'courseClass.teacher', 'courseClass.course');
        $financials = $payment->student->calculateStudentFinancials();

        return view('admin.payments.receipt-thermal', [
            'payment' => $payment,
            'financials' => $financials,
        ]);
    }



    public function activateScholarship(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'offer_key' => ['required', 'string', 'max:80'],
            'discount_percent' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        ScholarshipActivation::updateOrCreate([
            'student_id' => $validated['student_id'],
            'offer_key' => $validated['offer_key'],
        ], [
            'discount_percent' => $validated['discount_percent'],
            'activated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Scholarship offer applied successfully.');
    }
}
