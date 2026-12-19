<?php

namespace App\Http\Controllers;

use App\Models\EmployeePayment;
use App\Models\Teacher;
use App\Support\EmployeePaymentReceiptPdf;
use App\Support\EmployeePaymentService;
use App\Support\RoleNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminEmployeePaymentController extends Controller
{
    public function __construct(
        private EmployeePaymentService $employeePaymentService,
        private EmployeePaymentReceiptPdf $receiptPdf,
        private RoleNotificationService $roleNotificationService,
    ) {}

    public function index(Request $request): View
    {
        $status = strtolower((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('search', ''));

        $status = in_array($status, ['all', 'paid', 'unpaid', 'partial', 'pending'], true) ? $status : 'all';

        $overview = $this->employeePaymentService->overview($status, $search);

        return view('admin.employee-payments', [
            'rows' => $overview['rows'],
            'totals' => $overview['totals'],
            'role' => 'all',
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function update(Request $request, Teacher $employee): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'commission_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'amount_paid' => ['required', 'integer', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $newPaymentAmount = (int) $validated['amount_paid'];

        if ($request->expectsJson() && $newPaymentAmount <= 0) {
            return response()->json([
                'success' => false,
                'message' => __('Veuillez saisir un montant supérieur à 0 DA avant d\'enregistrer.'),
            ], 422);
        }

        $payment = DB::transaction(function () use ($employee, $validated, $newPaymentAmount, $request): ?EmployeePayment {
            /** @var Teacher $lockedTeacher */
            $lockedTeacher = Teacher::query()->lockForUpdate()->findOrFail($employee->id);

            if (isset($validated['commission_percentage'])) {
                $lockedTeacher->update(['commission_percentage' => (int) $validated['commission_percentage']]);
            }

            if ($newPaymentAmount <= 0) {
                return null;
            }

            $financials = $lockedTeacher->calculateFinancials();

            return EmployeePayment::create([
                'employee_id' => $lockedTeacher->id,
                'recorded_by' => $request->user()->id,
                'total_sessions' => $financials['total_sessions'],
                'total_revenue' => $financials['total_revenue'],
                'commission_percentage' => $financials['commission_percentage'],
                'expected_salary' => $financials['expected_salary'],
                'amount_paid' => $newPaymentAmount,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        if ($request->expectsJson() && $payment !== null) {
            $statusFilter = strtolower((string) $request->input('status', 'all'));
            $statusFilter = in_array($statusFilter, ['all', 'paid', 'unpaid', 'partial', 'pending'], true) ? $statusFilter : 'all';
            $searchFilter = trim((string) $request->input('search', ''));

            $overview = $this->employeePaymentService->overview($statusFilter, $searchFilter);
            $updatedRow = $overview['rows']->first(fn (array $r): bool => (int) $r['employee']->id === (int) $employee->id);
            if ($updatedRow === null) {
                $updatedRow = $this->employeePaymentService->employeeRow($employee->fresh());
            }

            $statusLabels = [
                'paid' => __('Réglé'),
                'partial' => __('Partiel'),
                'unpaid' => __('Non réglé'),
                'pending' => __('En attente'),
            ];

            return response()->json([
                'success' => true,
                'payment_id' => $payment->id,
                'ticket_url' => route('admin.employee-payments.ticket', ['employeePayment' => $payment->id, 'autoprint' => 0]),
                'row' => [
                    'employee_id' => (int) $employee->id,
                    'total_sessions' => (int) $updatedRow['total_sessions'],
                    'total_revenue' => (int) $updatedRow['total_revenue'],
                    'commission_percentage' => (int) $updatedRow['commission_percentage'],
                    'expected_salary' => (int) $updatedRow['expected_salary'],
                    'amount_paid' => (int) $updatedRow['amount_paid'],
                    'remaining' => (int) $updatedRow['remaining'],
                    'status' => (string) $updatedRow['status'],
                    'status_label' => $statusLabels[$updatedRow['status']] ?? (string) $updatedRow['status'],
                ],
                'totals' => $overview['totals'],
                'message' => __('Paiement enseignant enregistré avec succès ✓'),
            ], 201);
        }

        if ($payment === null) {
            return redirect()
                ->route('admin.employee-payments.index')
                ->with('success', __('Pourcentage de commission mis à jour avec succès.'));
        }

        return redirect()
            ->route('admin.employee-payments.index')
            ->with('success', __('Paiement enseignant enregistré avec succès ✓'));
    }

    public function updateRecord(Request $request, EmployeePayment $employeePayment): RedirectResponse
    {
        $validated = $request->validate([
            'amount_paid' => ['required', 'integer', 'min:1', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($employeePayment, $validated): void {
            /** @var EmployeePayment $locked */
            $locked = EmployeePayment::query()->lockForUpdate()->findOrFail($employeePayment->id);
            $locked->update([
                'amount_paid' => (int) $validated['amount_paid'],
                'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
            ]);
        });

        return redirect()->back()->with('success', __('Règlement enseignant modifié avec succès.'));
    }

    public function destroyRecord(EmployeePayment $employeePayment): RedirectResponse
    {
        DB::transaction(function () use ($employeePayment): void {
            EmployeePayment::query()->lockForUpdate()->findOrFail($employeePayment->id)->delete();
        });

        return redirect()->back()->with('success', __('Règlement enseignant supprimé. Les soldes et la comptabilité ont été recalculés.'));
    }

    public function show(Request $request, Teacher $employee): View
    {
        $employee->load(['employeePayment']);

        $employeePayment = $employee->employeePayment ?? new EmployeePayment;
        $paymentData = $this->employeePaymentService->employeeRow($employee);
        $paymentsHistory = EmployeePayment::query()
            ->where('employee_id', $employee->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.employee-payment-details', [
            'employee' => $employee,
            'employeePayment' => $employeePayment,
            'paymentData' => $paymentData,
            'paymentsHistory' => $paymentsHistory,
        ]);
    }

    public function receiptPdf(Request $request, Teacher $employee): Response
    {
        $employee->load(['employeePayment']);

        $employeePayment = $employee->employeePayment ?? new EmployeePayment;
        $paymentData = $this->employeePaymentService->employeeRow($employee);

        $pdf = $this->receiptPdf->render(
            employee: $employee,
            employeePayment: $employeePayment,
            paymentData: $paymentData,
        );

        $receiptIdentifier = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($employee->email ?? $employee->id));
        $filename = 'employee-payment-receipt-'.$receiptIdentifier.'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
        ]);
    }

    public function paymentTicket(EmployeePayment $employeePayment): View
    {
        $employeePayment->load('teacher');
        $financials = $employeePayment->teacher ? $employeePayment->teacher->calculateFinancials() : [];

        return view('admin.employee-payments.receipt-thermal', [
            'employeePayment' => $employeePayment,
            'financials' => $financials,
        ]);
    }
}
