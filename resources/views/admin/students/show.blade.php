<x-layouts.admin :title="__('Fiche Élève') . ' - ' . $student->name" :current-route="'admin.students.index'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <!-- Top header -->
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-700">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-zinc-200 pb-5">
            <div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.students.index') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50">
                        ←
                    </a>
                    <h1 class="text-3xl font-extrabold tracking-tight text-zinc-800">
                        {{ $student->name }}
                    </h1>
                </div>
                <p class="mt-1 text-sm text-zinc-500 pl-12">
                    Né(e) le {{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d/m/Y') : '--' }} • Inscrit le {{ $student->created_at ? $student->created_at->format('d/m/Y') : '-' }} {{ $student->phone ? '• ' . $student->phone : '' }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.students.print', $student) }}"
                    target="_blank"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-zinc-700 bg-white border border-zinc-300 shadow-xs hover:bg-zinc-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H7a2 2 0 00-2 2v4h10z"/></svg>
                    <span>{{ __('Imprimer Relevé A4') }}</span>
                </a>
            </div>
        </div>

        <!-- Financial KPI Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">{{ __('Séances Assistées') }}</p>
                <p class="mt-1 text-3xl font-black text-zinc-800">{{ $financials['attended_sessions'] }}</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">{{ __('Séances Payées') }}</p>
                <p class="mt-1 text-3xl font-black text-emerald-600">{{ $financials['paid_sessions'] }}</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">{{ __('Séances Impayées') }}</p>
                <p class="mt-1 text-3xl font-black {{ $financials['unpaid_sessions'] > 0 ? 'text-red-600' : 'text-zinc-800' }}">
                    {{ $financials['unpaid_sessions'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">{{ __('Montant Total Dû') }}</p>
                <p class="mt-1 text-2xl font-bold text-zinc-800">{{ number_format($financials['total_due_amount']) }} DA</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">{{ __('Solde Restant Dû') }}</p>
                <p class="mt-1 text-2xl font-bold {{ $financials['remaining_due_amount'] > 0 ? 'text-orange-600' : 'text-emerald-600' }}">
                    {{ number_format($financials['remaining_due_amount']) }} DA
                </p>
            </div>
        </div>

        <!-- Student Information & Groups -->
        <div class="rounded-3xl border border-zinc-200 p-6 bg-white shadow-xs">
            <h3 class="text-lg font-bold text-zinc-800 mb-3">{{ __('Groupes & Cours Inscrits') }}</h3>
            @if($enrolledClasses->isEmpty())
                <p class="text-sm text-zinc-400">{{ __('Aucun groupe assigné à cet élève pour le moment.') }}</p>
            @else
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($enrolledClasses as $class)
                        @php
                            $isStoppedInGroup = ($class->pivot?->status ?? \App\Models\CourseClass::ENROLLMENT_ACTIVE) === \App\Models\CourseClass::ENROLLMENT_STOPPED;
                            $stoppedAtLabel = $class->pivot?->stopped_at ? \Carbon\Carbon::parse($class->pivot->stopped_at)->format('d/m/Y') : null;
                        @endphp
                        <div class="rounded-2xl border p-4 flex flex-col justify-between gap-3 {{ $isStoppedInGroup ? 'border-amber-200 bg-amber-50/40' : 'border-zinc-200 bg-zinc-50' }}">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-bold text-sm {{ $isStoppedInGroup ? 'text-zinc-600' : 'text-zinc-900' }}">{{ $class->display_name }}</p>
                                    @if($isStoppedInGroup)
                                        <span class="shrink-0 inline-flex items-center rounded-lg border border-amber-300 bg-amber-100 px-2 py-0.5 text-xs font-extrabold text-amber-900">
                                            {{ __('Arrêté') }}
                                        </span>
                                    @else
                                        <span class="shrink-0 inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-800">
                                            {{ __('Actif') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs font-semibold text-[#006A41] mt-1">{{ number_format($class->course?->price_per_session ?? 0) }} DA / {{ __('séance') }}</p>
                                @if($isStoppedInGroup && $stoppedAtLabel)
                                    <p class="text-xs font-medium text-amber-800 mt-1">{{ __('Arrêté le') }} {{ $stoppedAtLabel }}</p>
                                @endif
                            </div>

                            <div class="pt-1 border-t border-zinc-200/70 flex justify-end">
                                <button
                                    type="button"
                                    onclick="openStudentEnrollmentStatusModal(this)"
                                    data-action-url="{{ route('admin.groups.students.status', ['group' => $class->id, 'student' => $student->id]) }}"
                                    data-group-name="{{ $class->display_name }}"
                                    data-target-status="{{ $isStoppedInGroup ? 'active' : 'stopped' }}"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl px-4 text-xs font-extrabold cursor-pointer {{ $isStoppedInGroup ? 'border border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100' }}"
                                >
                                    {{ $isStoppedInGroup ? __('Réactiver') : __('Arrêter') }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- History Tables: Attendance & Payments -->
        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Attendance History -->
            <div class="rounded-3xl border border-zinc-200 p-6 bg-white shadow-xs flex flex-col justify-between">
                <div>
                    <h3 class="text-lg font-bold text-zinc-800 mb-4">{{ __('Historique des Présences') }}</h3>
                    @if($attendanceRecords->isEmpty())
                        <p class="text-sm text-zinc-400 py-6 text-center">{{ __('Aucun enregistrement de présence.') }}</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-zinc-50 text-zinc-500 border-b border-zinc-200">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">{{ __('Date') }}</th>
                                        <th class="px-3 py-2 text-left font-semibold">{{ __('Cours / Groupe') }}</th>
                                        <th class="px-3 py-2 text-center font-semibold">{{ __('Statut') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($attendanceRecords as $rec)
                                        <tr class="border-b border-zinc-100">
                                            <td class="px-3 py-2.5 font-medium text-zinc-700">
                                                {{ \Carbon\Carbon::parse($rec->date)->format('d/m/Y') }}
                                            </td>
                                            <td class="px-3 py-2.5 text-zinc-600">
                                                {{ $rec->courseClass?->display_name ?? ("Groupe #" . $rec->class_id) }}
                                            </td>
                                            <td class="px-3 py-2.5 text-center">
                                                @if($rec->status === 'present')
                                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-bold bg-green-100 text-green-800">{{ __('Présent') }}</span>
                                                @else
                                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-bold bg-red-100 text-red-800">{{ __('Absent') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @if($attendanceRecords->hasPages())
                    <div class="mt-4 border-t border-zinc-100 pt-3">
                        {{ $attendanceRecords->links() }}
                    </div>
                @endif
            </div>

            <!-- Payment History -->
            <div class="rounded-3xl border border-zinc-200 p-6 bg-white shadow-xs">
                <h3 class="text-lg font-bold text-zinc-800 mb-4">{{ __('Historique des Règlements') }}</h3>
                @if($tuitionPayments->isEmpty())
                    <p class="text-sm text-zinc-400 py-6 text-center">{{ __('Aucun paiement effectué.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-zinc-50 text-zinc-500 border-b border-zinc-200">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">{{ __('Date & Heure') }}</th>
                                    <th class="px-3 py-2 text-left font-semibold">Groupe</th>
                                    <th class="px-3 py-2 text-left font-semibold">{{ __('Montant') }}</th>
                                    <th class="px-3 py-2 text-center font-semibold">{{ __('Séances') }}</th>
                                    <th class="px-3 py-2 text-right font-semibold">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tuitionPayments as $pay)
                                    <tr class="border-b border-zinc-100">
                                        <td class="px-3 py-2.5 font-medium text-zinc-700">
                                            {{ $pay->created_at ? $pay->created_at->format('d/m/Y H:i') : \Carbon\Carbon::parse($pay->paid_on)->format('d/m/Y') }}
                                        </td>
                                        <td class="px-3 py-2.5 font-medium text-zinc-600">
                                            {{ $pay->courseClass?->display_name ?? __('Général') }}
                                        </td>
                                        <td class="px-3 py-2.5 font-bold text-emerald-600">
                                            {{ number_format($pay->amount) }} DA
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-semibold text-zinc-700">
                                            +{{ $pay->sessions_purchased }}
                                        </td>
                                        <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    onclick="window.printThermalReceipt(@js(route('admin.payments.ticket', ['payment' => $pay, 'autoprint' => 0])))"
                                                    class="inline-flex min-h-[44px] items-center gap-1 text-xs font-bold text-zinc-700 hover:bg-zinc-100 border border-zinc-200 px-2.5 rounded-xl bg-zinc-50 cursor-pointer"
                                                >
                                                    <span>🖨️ {{ __('Imprimer reçu') }}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="openEditStudentPaymentModal(this)"
                                                    data-id="{{ $pay->id }}"
                                                    data-student-name="{{ $student->name }}"
                                                    data-amount="{{ $pay->amount }}"
                                                    data-sessions="{{ $pay->sessions_purchased }}"
                                                    data-paid-on="{{ $pay->paid_on ? $pay->paid_on->format('Y-m-d') : ($pay->created_at?->format('Y-m-d') ?? now()->toDateString()) }}"
                                                    data-method="{{ $pay->method }}"
                                                    data-class-id="{{ $pay->class_id ?? '' }}"
                                                    data-reference="{{ $pay->reference ?? '' }}"
                                                    data-notes="{{ $pay->notes ?? '' }}"
                                                    data-student-due="{{ $financials['total_due_amount'] ?? 0 }}"
                                                    data-student-paid="{{ $financials['total_paid_amount'] ?? 0 }}"
                                                    class="inline-flex min-h-[44px] items-center gap-1 rounded-xl border border-blue-200 bg-blue-50 px-2.5 text-xs font-bold text-blue-800 hover:bg-blue-100 cursor-pointer"
                                                    title="{{ __('Modifier le paiement') }}"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="openDeleteStudentPaymentModal(this)"
                                                    data-id="{{ $pay->id }}"
                                                    data-student-name="{{ $student->name }}"
                                                    data-amount="{{ $pay->amount }}"
                                                    data-sessions="{{ $pay->sessions_purchased }}"
                                                    data-paid-on-display="{{ $pay->paid_on ? $pay->paid_on->format('d/m/Y') : ($pay->created_at?->format('d/m/Y') ?? '--') }}"
                                                    class="inline-flex min-h-[44px] items-center gap-1 rounded-xl border border-red-200 bg-red-50 px-2.5 text-xs font-bold text-red-700 hover:bg-red-100 cursor-pointer"
                                                    title="{{ __('Supprimer') }}"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if(isset($allClasses))
        @include('admin.partials.student-payment-modals', ['allClasses' => $allClasses])
    @endif

    <!-- Tactile Stop / Reactivate Enrollment Confirmation Modal (no note field) -->
    <div id="studentEnrollmentStatusModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeStudentEnrollmentStatusModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <h3 id="studentEnrollmentStatusTitle" class="text-xl font-black text-zinc-900"></h3>
            <p id="studentEnrollmentStatusGroup" class="mt-2 text-base font-extrabold text-zinc-800"></p>
            <p id="studentEnrollmentStatusDesc" class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-bold text-amber-900"></p>
            <form id="studentEnrollmentStatusForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
                @csrf
                @method('PATCH')
                <input type="hidden" id="studentEnrollmentStatusInput" name="status" value="stopped">
                <button type="button" onclick="closeStudentEnrollmentStatusModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" id="studentEnrollmentStatusConfirm" class="min-h-[48px] rounded-xl bg-amber-600 px-5 text-sm font-extrabold text-white hover:bg-amber-700 cursor-pointer">{{ __('Confirmer') }}</button>
            </form>
        </div>
    </div>

    <script>
        function openStudentEnrollmentStatusModal(btn) {
            const url = btn.getAttribute('data-action-url');
            const groupName = btn.getAttribute('data-group-name') || '';
            const targetStatus = btn.getAttribute('data-target-status') || 'stopped';
            const isStopping = targetStatus === 'stopped';

            document.getElementById('studentEnrollmentStatusForm').action = url;
            document.getElementById('studentEnrollmentStatusInput').value = targetStatus;
            document.getElementById('studentEnrollmentStatusTitle').textContent = isStopping
                ? @json(__('Marquer cet élève comme arrêté ?'))
                : @json(__('Réactiver cet élève dans ce groupe ?'));
            document.getElementById('studentEnrollmentStatusGroup').textContent = groupName;
            document.getElementById('studentEnrollmentStatusDesc').textContent = isStopping
                ? @json(__('L\'élève sera masqué de l\'appel quotidien de ce groupe mais son historique de présences et ses paiements seront conservés intégralement. Cette action est réversible à tout moment.'))
                : @json(__('L\'élève réapparaîtra dans la liste active de l\'appel quotidien pour ce groupe.'));

            const confirmBtn = document.getElementById('studentEnrollmentStatusConfirm');
            confirmBtn.textContent = isStopping ? @json(__('Arrêter')) : @json(__('Réactiver'));
            confirmBtn.className = isStopping
                ? 'min-h-[48px] rounded-xl bg-amber-600 px-5 text-sm font-extrabold text-white hover:bg-amber-700 cursor-pointer'
                : 'min-h-[48px] rounded-xl bg-[#006A41] px-5 text-sm font-extrabold text-white hover:bg-[#034C3C] cursor-pointer';

            const modal = document.getElementById('studentEnrollmentStatusModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeStudentEnrollmentStatusModal() {
            const modal = document.getElementById('studentEnrollmentStatusModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-layouts.admin>
