<x-layouts.admin :title="__('Fiche Enseignant') . ' - ' . $teacher->name" :current-route="'admin.employees.index'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <!-- Top header -->
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">
                {{ session('success') }}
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
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.employees.index') }}" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border-2 border-zinc-200 bg-white px-3.5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="{{ app()->getLocale() === 'ar' ? 'M9 5l7 7-7 7' : 'M15 19l-7-7 7-7' }}"/></svg>
                        <span>{{ __('Retour') }}</span>
                    </a>
                    <h1 class="text-3xl font-extrabold tracking-tight text-zinc-800">
                        {{ $teacher->name }}
                    </h1>
                </div>
                <p class="mt-1 text-sm text-zinc-500 pl-12">
                    Enseignant • {{ $teacher->email }} {{ $teacher->phone ? '• ' . $teacher->phone : '' }} • Taux Commission: <strong>{{ $teacher->commission_percentage ?? 50 }}%</strong>
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.teachers.print', $teacher) }}"
                    target="_blank"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-zinc-700 bg-white border border-zinc-300 shadow-xs hover:bg-zinc-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H7a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Imprimer Fiche A4</span>
                </a>
            </div>
        </div>

        <!-- Financial Summary KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Séances Réalisées</p>
                <p class="mt-1 text-3xl font-black text-zinc-800">{{ $financials['total_sessions'] }}</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">CA Généré</p>
                <p class="mt-1 text-2xl font-bold text-zinc-800">{{ number_format($financials['total_revenue']) }} DA</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Part Enseignant ({{ $teacher->commission_percentage ?? 50 }}%)</p>
                <p class="mt-1 text-2xl font-bold text-[#006A41]">{{ number_format($financials['expected_salary']) }} DA</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Total Versé</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600">{{ number_format($financials['amount_paid']) }} DA</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">{{ __('Solde Restant Dû') }}</p>
                <p class="mt-1 text-2xl font-bold {{ $financials['remaining'] > 0 ? 'text-orange-600' : 'text-emerald-600' }}">
                    {{ number_format($financials['remaining']) }} DA
                </p>
            </div>
        </div>

        <!-- Groups taught -->
        <div class="rounded-3xl border border-zinc-200 p-6 bg-white shadow-xs">
            <h3 class="text-lg font-bold text-zinc-800 mb-3">Groupes & Cours Pris en Charge</h3>
            @if($taughtClasses->isEmpty())
                <p class="text-sm text-zinc-400">Aucun groupe attribué à cet enseignant pour le moment.</p>
            @else
                <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                    @foreach($taughtClasses as $group)
                        <div class="rounded-xl border border-zinc-200 p-3 bg-zinc-50">
                            <p class="font-bold text-sm text-zinc-800">{{ $group->display_name }}</p>
                            <p class="text-xs text-zinc-500 mt-0.5">{{ \App\Models\CourseClass::formatStudentCount($group->students->count()) }}</p>
                            <p class="text-xs font-semibold text-[#006A41] mt-1">{{ number_format($group->course?->price_per_session ?? 0) }} DA / élève / séance</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- History Tables: Taught Sessions & Received Payouts -->
        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Taught Sessions History -->
            <div class="rounded-3xl border border-zinc-200 p-6 bg-white shadow-xs">
                <h3 class="text-lg font-bold text-zinc-800 mb-4">Historique des Séances Dispensées</h3>
                @if(collect($sessionHistory)->isEmpty())
                    <p class="text-sm text-zinc-400 py-6 text-center">Aucune séance effectuée.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-zinc-50 text-zinc-500 border-b border-zinc-200">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">{{ __('Date') }}</th>
                                    <th class="px-3 py-2 text-left font-semibold">Cours</th>
                                    <th class="px-3 py-2 text-center font-semibold">Élèves Présents</th>
                                    <th class="px-3 py-2 text-right font-semibold">Revenu Séance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sessionHistory as $sess)
                                    <tr class="border-b border-zinc-100">
                                        <td class="px-3 py-2.5 font-medium text-zinc-700">
                                            {{ \Carbon\Carbon::parse($sess->date)->format('d/m/Y') }}
                                        </td>
                                        <td class="px-3 py-2.5 text-zinc-600">
                                            {{ $sess->course_name }} (Groupe #{{ $sess->class_id }})
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-bold text-zinc-800">
                                            {{ $sess->present_count }}
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-emerald-600">
                                            {{ number_format($sess->present_count * $sess->price_per_session) }} DA
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Payments Received History -->
            <div class="rounded-3xl border border-zinc-200 p-6 bg-white shadow-xs">
                <h3 class="text-lg font-bold text-zinc-800 mb-4">Historique des Règlements Perçus</h3>
                @if($employeePayments->isEmpty())
                    <p class="text-sm text-zinc-400 py-6 text-center">Aucun versement enregistré.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-zinc-50 text-zinc-500 border-b border-zinc-200">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">{{ __('Date & Heure') }}</th>
                                    <th class="px-3 py-2 text-left font-semibold">Montant Versé</th>
                                    <th class="px-3 py-2 text-center font-semibold">Commission</th>
                                    <th class="px-3 py-2 text-right font-semibold">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($employeePayments as $payout)
                                    <tr class="border-b border-zinc-100">
                                        <td class="px-3 py-2.5 font-medium text-zinc-700">
                                            {{ $payout->created_at ? $payout->created_at->format('d/m/Y H:i') : '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 font-bold text-emerald-600">
                                            {{ number_format($payout->amount_paid) }} DA
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-semibold text-zinc-700">
                                            {{ $payout->commission_percentage }} %
                                        </td>
                                        <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    onclick="window.printThermalReceipt(@js(route('admin.employee-payments.ticket', ['employeePayment' => $payout, 'autoprint' => 0])))"
                                                    class="inline-flex min-h-[44px] items-center gap-1 text-xs font-bold text-zinc-700 hover:bg-zinc-100 border border-zinc-200 px-2.5 rounded-xl bg-zinc-50 cursor-pointer"
                                                >
                                                    <span>🖨️ {{ __('Reçu') }}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="openEditEmployeePaymentModal(this)"
                                                    data-id="{{ $payout->id }}"
                                                    data-amount="{{ $payout->amount_paid }}"
                                                    data-notes="{{ $payout->notes ?? '' }}"
                                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-blue-200 bg-blue-50 px-2.5 text-blue-800 hover:bg-blue-100 cursor-pointer"
                                                    title="{{ __('Modifier') }}"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="openDeleteEmployeePaymentModal(this)"
                                                    data-id="{{ $payout->id }}"
                                                    data-teacher="{{ $teacher->name }}"
                                                    data-amount="{{ $payout->amount_paid }}"
                                                    data-date="{{ $payout->created_at?->format('d/m/Y') ?? '' }}"
                                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-red-200 bg-red-50 px-2.5 text-red-700 hover:bg-red-100 cursor-pointer"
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

    @include('admin.partials.employee-payment-modals')
</x-layouts.admin>
