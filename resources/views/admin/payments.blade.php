<x-layouts.admin :title="__('Paiements Élèves')" :current-route="'admin.payments'">
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold tracking-tight md:text-4xl text-zinc-800 leading-tight">
            {{ __('Paiements des Élèves') }}
        </h1>
        <p class="mt-2 text-base text-zinc-500">
            {{ __('Suivez l\'état des versements des étudiants, encaissez les séances et imprimez les reçus thermiques.') }}
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold bg-green-50 border-green-200 text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold bg-red-50 border-red-200 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-xl border px-4 py-3 bg-red-50 border-red-200 text-red-800">
            <ul class="list-disc space-y-1 pl-5 text-sm font-semibold">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <p class="text-sm text-zinc-400 font-medium">{{ __('Élèves Suivis') }}</p>
            <p id="stu-kpi-total-students" class="mt-1 text-3xl font-bold text-zinc-800">{{ $totalStudents }}</p>
        </div>
        <div class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <p class="text-sm text-zinc-400 font-medium">{{ __('Montant Total Dû') }}</p>
            <p id="stu-kpi-total-due" class="mt-1 text-2xl font-bold text-zinc-800">{{ number_format($totalEstimatedRevenue) }} DA</p>
        </div>
        <div class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <p class="text-sm text-zinc-400 font-medium">{{ __('Montant Recouvré') }}</p>
            <p id="stu-kpi-total-collected" class="mt-1 text-2xl font-bold text-green-700">{{ number_format($totalCollected) }} DA</p>
        </div>
        <div class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <p class="text-sm text-zinc-400 font-medium">{{ __('Solde Restant (Dettes)') }}</p>
            <p id="stu-kpi-total-outstanding" class="mt-1 text-2xl font-bold text-orange-700">{{ number_format($totalOutstanding) }} DA</p>
        </div>
        <div class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <p class="text-sm text-zinc-400 font-medium">{{ __('Réglés / En attente') }}</p>
            <p id="stu-kpi-paid-pending" class="mt-1 text-lg font-bold text-zinc-800">{{ $paidCount }} / {{ $pendingCount }}</p>
        </div>
    </div>

    <div class="mb-4 rounded-2xl border border-zinc-200 p-4 bg-white">
        <form method="GET" action="{{ route('admin.payments') }}" class="grid gap-3 md:grid-cols-3">
            <div>
                <label for="search" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Rechercher un Étudiant') }}</label>
                <input
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    type="text"
                    placeholder="{{ __('Nom ou email') }}"
                    class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none bg-zinc-50 focus:bg-white focus:ring-2 focus:ring-[#006A41]"
                >
            </div>

            <div>
                <label for="status" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Statut de Paiement') }}</label>
                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none bg-zinc-50 focus:bg-white focus:ring-2 focus:ring-[#006A41]"
                >
                    <option value="" @selected($status === '')>{{ __('Tous') }}</option>
                    <option value="paid" @selected($status === 'paid')>{{ __('Réglé') }}</option>
                    <option value="pending" @selected($status === 'pending')>{{ __('En attente') }}</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] cursor-pointer"
                >
                    {{ __('Filtrer') }}
                </button>
                <a
                    href="{{ route('admin.payments') }}"
                    class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50"
                >
                    {{ __('Réinitialiser') }}
                </a>
            </div>
        </form>
    </div>

    <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm">
        @if($payments->isEmpty())
            <div class="p-12 text-center">
                <p class="text-lg font-semibold text-zinc-700">{{ __('Aucun enregistrement de paiement trouvé') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50">
                        <tr class="border-b border-zinc-200 text-zinc-500">
                            <th class="px-3 py-3 text-left font-semibold">{{ __('Étudiant') }}</th>
                            <th class="px-2.5 py-3 text-left font-semibold">{{ __('Montant Dû') }}</th>
                            <th class="px-2.5 py-3 text-left font-semibold">{{ __('Montant Payé') }}</th>
                            <th class="px-2.5 py-3 text-left font-semibold">{{ __('Reste à Payer') }}</th>
                            <th class="px-2.5 py-3 text-left font-semibold">{{ __('Statut') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('Action (Encaisser)') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                            @php
                                $student = $payment['student'];
                                $netDue = (int) ($payment['net_due'] ?? $payment['course_price'] ?? 0);
                                $latestTicketUrl = !empty($payment['latest_payment_id'])
                                    ? route('admin.payments.ticket', ['payment' => $payment['latest_payment_id'], 'autoprint' => 0])
                                    : '';
                            @endphp
                            <tr id="stu-pay-row-{{ $student->id }}" data-student-row="{{ $student->id }}" data-dirty="0" class="border-b border-zinc-100 hover:bg-zinc-50/50">
                                <td class="px-3 py-3 max-w-[13rem]">
                                    <a href="{{ route('admin.students.show', $student) }}" class="font-bold text-zinc-900 hover:text-[#006A41] hover:underline block truncate" title="{{ $student->name }}">{{ $student->name }}</a>
                                    <p class="text-xs text-zinc-500 font-medium truncate" title="{{ $payment['selected_course_name'] }}">
                                        {{ $payment['selected_course_name'] }}
                                    </p>
                                </td>
                                <td data-stu-due class="px-2.5 py-3 font-semibold text-zinc-800 whitespace-nowrap">
                                    {{ number_format($netDue) }} DA
                                </td>
                                <td data-stu-paid class="px-2.5 py-3 text-green-700 font-semibold whitespace-nowrap">{{ number_format($payment['amount_paid']) }} DA</td>
                                <td data-stu-balance class="px-2.5 py-3 font-semibold whitespace-nowrap">
                                    @if($payment['balance'] > 0)
                                        <span class="text-orange-700">{{ number_format($payment['balance']) }} DA</span>
                                    @elseif(($payment['advance_amount'] ?? 0) > 0)
                                        <div class="inline-flex flex-col items-start gap-0.5 leading-tight">
                                            <span class="inline-flex rounded-full border border-purple-200 bg-purple-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-purple-800">{{ __('Avance') }}</span>
                                            <span class="font-extrabold text-purple-700">+ {{ number_format($payment['advance_amount']) }} DA</span>
                                        </div>
                                    @else
                                        <span class="text-emerald-700">0 DA</span>
                                    @endif
                                </td>
                                <td data-stu-status class="px-2.5 py-3 whitespace-nowrap">
                                    @if(($payment['advance_amount'] ?? 0) > 0)
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-purple-100 text-purple-800">
                                            {{ __('Crédit') }}
                                        </span>
                                    @elseif($payment['status'] === 'paid')
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-green-100 text-green-800">
                                            {{ __('Réglé') }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-yellow-100 text-yellow-800">
                                            {{ __('En attente') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    <form method="POST" action="{{ route('admin.payments.store') }}" data-student-payment-form data-student-id="{{ $student->id }}" class="flex items-center justify-end gap-1.5">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                                        <select
                                            name="class_id"
                                            required
                                            @disabled(! $paymentsEnabled)
                                            class="w-44 sm:w-48 min-h-[44px] rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs font-semibold bg-zinc-50 focus:bg-white focus:ring-1 focus:ring-[#006A41] outline-none"
                                            title="{{ __('Sélectionner un groupe') }}"
                                        >
                                            <option value="" disabled @selected($student->enrolledClasses->count() !== 1)>{{ __('Groupe...') }}</option>
                                            @foreach($student->enrolledClasses as $class)
                                                <option
                                                    value="{{ $class->id }}"
                                                    data-price="{{ (int) ($class->course?->price_per_session ?: $class->course?->price ?: 0) }}"
                                                    @selected($student->enrolledClasses->count() === 1)
                                                >{{ $class->display_name }}</option>
                                            @endforeach
                                        </select>
                                        <input
                                            type="number"
                                            name="amount"
                                            min="1"
                                            max="100000000"
                                            step="1"
                                            required
                                            @disabled(! $paymentsEnabled)
                                            class="w-24 sm:w-28 min-h-[44px] rounded-lg border border-zinc-200 px-2.5 py-1.5 text-sm font-bold bg-zinc-50 focus:bg-white focus:ring-1 focus:ring-[#006A41] outline-none"
                                            placeholder="{{ __('DA') }}"
                                            title="{{ __('Montant (DA)') }}"
                                        >
                                        <div class="flex flex-col gap-1 shrink-0 min-w-[122px]">
                                            <button
                                                type="submit"
                                                data-stu-save-btn
                                                @disabled(! $paymentsEnabled)
                                                class="inline-flex min-h-[38px] w-full items-center justify-center gap-1 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-extrabold text-white bg-[#006A41] hover:bg-[#034C3C] transition cursor-pointer shadow-xs"
                                            >
                                                <span>✓</span>
                                                <span>{{ __('Enregistrer') }}</span>
                                            </button>
                                            <button
                                                type="button"
                                                data-stu-print-btn
                                                data-last-ticket-url="{{ $latestTicketUrl }}"
                                                @disabled(! $paymentsEnabled)
                                                class="inline-flex min-h-[38px] w-full items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-xs font-extrabold transition cursor-pointer {{ $latestTicketUrl !== '' ? 'border-zinc-300 bg-white text-zinc-800 hover:bg-zinc-100' : 'border-dashed border-zinc-300 bg-zinc-50 text-zinc-500 hover:bg-zinc-100' }}"
                                            >
                                                <span>🖨️</span>
                                                <span>{{ __('Imprimer reçu') }}</span>
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(method_exists($payments, 'hasPages') && $payments->hasPages())
                <div class="border-t border-zinc-100 px-6 py-4">
                    {{ $payments->links() }}
                </div>
            @endif
        @endif
    </section>

    <!-- Historique des Paiements Enregistrés (Modifier / Supprimer / Réimprimer Reçu) -->
    @if(isset($recentPayments))
        <section class="mt-8 overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 bg-zinc-50/70 px-6 py-4">
                <div>
                    <h2 class="text-xl font-extrabold text-zinc-900">{{ __('Historique des Paiements Enregistrés') }}</h2>
                    <p class="text-xs font-medium text-zinc-500">{{ __('Corrigez ou annulez un versement en cas d\'erreur de saisie : les soldes, présences payées et la comptabilité se recalculent automatiquement.') }}</p>
                </div>
                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-extrabold text-emerald-800">
                    <span id="recent-payments-total">{{ $recentPayments->total() }}</span> {{ __('versement(s)') }}
                </span>
            </div>

            <div id="recent-payments-empty" class="{{ $recentPayments->isEmpty() ? '' : 'hidden' }} p-10 text-center text-sm font-semibold text-zinc-400">
                {{ __('Aucun paiement enregistré pour le moment.') }}
            </div>

            <div id="recent-payments-table-wrap" class="{{ $recentPayments->isEmpty() ? 'hidden' : '' }} overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 border-b border-zinc-200 text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">{{ __('Reçu / Date') }}</th>
                            <th class="px-4 py-3 text-left font-bold">{{ __('Élève') }}</th>
                            <th class="px-4 py-3 text-left font-bold">{{ __('Groupe') }}</th>
                            <th class="px-4 py-3 text-right font-bold">{{ __('Montant versé') }}</th>
                            <th class="px-4 py-3 text-center font-bold">{{ __('Séances') }}</th>
                            <th class="px-4 py-3 text-left font-bold">{{ __('Mode & Note') }}</th>
                            <th class="px-4 py-3 text-right font-bold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="recent-payments-tbody" class="divide-y divide-zinc-100">
                        @php
                            $methodLabels = [
                                'cash' => __('Espèces'),
                                'bank_transfer' => __('Baridi Mob'),
                                'card' => __('Carte'),
                            ];
                        @endphp
                        @foreach($recentPayments as $recPay)
                            @php
                                $stFin = $studentFinancialsMap[$recPay->student_id] ?? ['total_due' => 0, 'total_paid' => (int) $recPay->amount];
                                $paidDateStr = $recPay->paid_on ? $recPay->paid_on->format('Y-m-d') : ($recPay->created_at?->format('Y-m-d') ?? now()->toDateString());
                                $paidDateDisplay = $recPay->paid_on ? $recPay->paid_on->format('d/m/Y') : ($recPay->created_at?->format('d/m/Y') ?? '--');
                                $recTicketUrl = route('admin.payments.ticket', ['payment' => $recPay->id, 'autoprint' => 0]);
                            @endphp
                            <tr class="hover:bg-zinc-50/70">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <p class="font-extrabold text-zinc-800">REC-STU-{{ str_pad((string) $recPay->id, 5, '0', STR_PAD_LEFT) }}</p>
                                    <p class="text-xs text-zinc-500">{{ $paidDateDisplay }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($recPay->student)
                                        <a href="{{ route('admin.students.show', $recPay->student) }}" class="font-bold text-zinc-900 hover:text-[#006A41] hover:underline">{{ $recPay->student->name }}</a>
                                    @else
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-zinc-700 font-medium">
                                    {{ $recPay->courseClass?->display_name ?? __('Général') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-black text-emerald-700 whitespace-nowrap">
                                    {{ number_format($recPay->amount) }} DA
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold text-zinc-800">
                                    +{{ $recPay->sessions_purchased }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-bold text-zinc-700">
                                        {{ $methodLabels[$recPay->method] ?? ucfirst((string) $recPay->method) }}
                                    </span>
                                    @if($recPay->notes)
                                        <p class="mt-1 text-xs text-zinc-500 max-w-xs truncate" title="{{ $recPay->notes }}">{{ $recPay->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            onclick="window.printThermalReceipt(@js($recTicketUrl))"
                                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3 text-xs font-extrabold text-zinc-700 hover:bg-zinc-100 cursor-pointer"
                                            title="{{ __('Imprimer le reçu') }}"
                                        >
                                            <span>🖨️</span>
                                            <span>{{ __('Imprimer reçu') }}</span>
                                        </button>

                                        <button
                                            type="button"
                                            onclick="openEditStudentPaymentModal(this)"
                                            data-id="{{ $recPay->id }}"
                                            data-ticket-url="{{ $recTicketUrl }}"
                                            data-student-name="{{ $recPay->student?->name ?? '' }}"
                                            data-amount="{{ $recPay->amount }}"
                                            data-sessions="{{ $recPay->sessions_purchased }}"
                                            data-paid-on="{{ $paidDateStr }}"
                                            data-method="{{ $recPay->method }}"
                                            data-class-id="{{ $recPay->class_id ?? '' }}"
                                            data-reference="{{ $recPay->reference ?? '' }}"
                                            data-notes="{{ $recPay->notes ?? '' }}"
                                            data-student-due="{{ $stFin['total_due'] }}"
                                            data-student-paid="{{ $stFin['total_paid'] }}"
                                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-extrabold text-blue-800 hover:bg-blue-100 cursor-pointer"
                                            title="{{ __('Modifier le paiement') }}"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>{{ __('Modifier') }}</span>
                                        </button>

                                        <button
                                            type="button"
                                            onclick="openDeleteStudentPaymentModal(this)"
                                            data-id="{{ $recPay->id }}"
                                            data-student-name="{{ $recPay->student?->name ?? '' }}"
                                            data-amount="{{ $recPay->amount }}"
                                            data-sessions="{{ $recPay->sessions_purchased }}"
                                            data-paid-on-display="{{ $paidDateDisplay }}"
                                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-extrabold text-red-700 hover:bg-red-100 cursor-pointer"
                                            title="{{ __('Supprimer') }}"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>{{ __('Supprimer') }}</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($recentPayments->hasPages())
                <div class="border-t border-zinc-100 px-6 py-4">
                    {{ $recentPayments->links() }}
                </div>
            @endif
        </section>

        @include('admin.partials.student-payment-modals', ['allClasses' => $allClasses])
    @endif

    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const filterStatus = @json($status);
            const filterSearch = @json($search);
            const i18n = {
                saveFirst: @json(__('Veuillez d\'abord cliquer sur « Enregistrer » avant d\'imprimer le reçu.')),
                noReceiptYet: @json(__('Aucun paiement enregistré pour cet élève. Enregistrez d\'abord un paiement.')),
                selectGroup: @json(__('Veuillez sélectionner un groupe.')),
                invalidAmount: @json(__('Veuillez saisir un montant supérieur à 0 DA avant d\'enregistrer.')),
                saving: @json(__('Enregistrement...')),
                saveBtn: @json(__('Enregistrer')),
                printBtn: @json(__('Imprimer reçu')),
                editBtn: @json(__('Modifier')),
                deleteBtn: @json(__('Supprimer')),
                savedOk: @json(__('Paiement enregistré avec succès ✓')),
                credit: @json(__('Crédit')),
                paid: @json(__('Réglé')),
                pending: @json(__('En attente')),
                advance: @json(__('Avance')),
                networkError: @json(__('Erreur de connexion. Réessayez.')),
            };

            const fmtNum = (n) => Number(n || 0).toLocaleString('en-US');
            const escHtml = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            function prependHistoryEntry(h) {
                const tbody = document.getElementById('recent-payments-tbody');
                const emptyEl = document.getElementById('recent-payments-empty');
                const wrapEl = document.getElementById('recent-payments-table-wrap');
                if (!tbody || !h) return;

                emptyEl?.classList.add('hidden');
                wrapEl?.classList.remove('hidden');

                const tr = document.createElement('tr');
                tr.className = 'hover:bg-zinc-50/70 bg-emerald-50/40 transition-colors';
                tr.innerHTML = `
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <p class="font-extrabold text-zinc-800">${escHtml(h.receipt_code)}</p>
                        <p class="text-xs text-zinc-500">${escHtml(h.paid_on_display)}</p>
                    </td>
                    <td class="px-4 py-3.5">
                        <a href="${escHtml(h.student_show_url)}" class="font-bold text-zinc-900 hover:text-[#006A41] hover:underline">${escHtml(h.student_name)}</a>
                    </td>
                    <td class="px-4 py-3.5 text-zinc-700 font-medium">${escHtml(h.group_name)}</td>
                    <td class="px-4 py-3.5 text-right font-black text-emerald-700 whitespace-nowrap">${fmtNum(h.amount)} DA</td>
                    <td class="px-4 py-3.5 text-center font-bold text-zinc-800">+${Number(h.sessions_purchased || 0)}</td>
                    <td class="px-4 py-3.5">
                        <span class="inline-flex rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-bold text-zinc-700">${escHtml(h.method_label)}</span>
                        ${h.notes ? `<p class="mt-1 text-xs text-zinc-500 max-w-xs truncate">${escHtml(h.notes)}</p>` : ''}
                    </td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-2">
                            <button type="button" data-dyn-print class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3 text-xs font-extrabold text-zinc-700 hover:bg-zinc-100 cursor-pointer">
                                <span>🖨️</span><span>${escHtml(i18n.printBtn)}</span>
                            </button>
                            <button type="button" onclick="openEditStudentPaymentModal(this)"
                                data-id="${h.id}"
                                data-ticket-url="${escHtml(h.ticket_url)}"
                                data-student-name="${escHtml(h.student_name)}"
                                data-amount="${h.amount}"
                                data-sessions="${h.sessions_purchased}"
                                data-paid-on="${escHtml(h.paid_on)}"
                                data-method="${escHtml(h.method)}"
                                data-class-id="${h.class_id || ''}"
                                data-reference="${escHtml(h.reference || '')}"
                                data-notes="${escHtml(h.notes || '')}"
                                data-student-due="${h.student_due || 0}"
                                data-student-paid="${h.student_paid || 0}"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-extrabold text-blue-800 hover:bg-blue-100 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>${escHtml(i18n.editBtn)}</span>
                            </button>
                            <button type="button" onclick="openDeleteStudentPaymentModal(this)"
                                data-id="${h.id}"
                                data-student-name="${escHtml(h.student_name)}"
                                data-amount="${h.amount}"
                                data-sessions="${h.sessions_purchased}"
                                data-paid-on-display="${escHtml(h.paid_on_display)}"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-extrabold text-red-700 hover:bg-red-100 cursor-pointer">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>${escHtml(i18n.deleteBtn)}</span>
                            </button>
                        </div>
                    </td>
                `;

                tr.querySelector('[data-dyn-print]')?.addEventListener('click', () => {
                    window.printThermalReceipt(h.ticket_url);
                });

                tbody.insertBefore(tr, tbody.firstChild);
            }

            document.querySelectorAll('form[data-student-payment-form]').forEach((form) => {
                const studentId = form.getAttribute('data-student-id');
                const row = document.getElementById('stu-pay-row-' + studentId);
                const classSelect = form.querySelector('select[name="class_id"]');
                const amountInput = form.querySelector('input[name="amount"]');
                const saveBtn = form.querySelector('[data-stu-save-btn]');
                const printBtn = form.querySelector('[data-stu-print-btn]');

                const getSelectedGroupUnitPrice = () => {
                    const selectedOpt = classSelect?.options[classSelect.selectedIndex];
                    return Math.max(0, parseInt(selectedOpt?.getAttribute('data-price') || '0', 10) || 0);
                };

                const refreshAmountHint = () => {
                    if (!amountInput) return;
                    const unitPrice = getSelectedGroupUnitPrice();
                    amountInput.title = unitPrice > 0 ? `${unitPrice.toLocaleString()} DA / ${@json(__('séance'))}` : @json(__('Montant (DA)'));
                };

                const updateDirtyFlag = () => {
                    const amt = parseInt(amountInput?.value || '0', 10) || 0;
                    row?.setAttribute('data-dirty', amt > 0 ? '1' : '0');
                };

                refreshAmountHint();
                classSelect?.addEventListener('change', () => {
                    refreshAmountHint();
                    updateDirtyFlag();
                });
                amountInput?.addEventListener('input', updateDirtyFlag);

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const classId = Number(classSelect?.value || 0);
                    const amount = Math.max(0, parseInt(amountInput?.value || '0', 10) || 0);

                    if (!classId) {
                        window.showHabibaToast(i18n.selectGroup, 'warning');
                        classSelect?.focus();
                        return;
                    }
                    if (amount <= 0) {
                        window.showHabibaToast(i18n.invalidAmount, 'warning');
                        amountInput?.focus();
                        return;
                    }

                    if (saveBtn) {
                        saveBtn.disabled = true;
                        saveBtn.textContent = i18n.saving;
                    }

                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                student_id: Number(studentId),
                                class_id: classId,
                                amount: amount,
                                include_kpis: true,
                                filter_status: filterStatus,
                                filter_search: filterSearch,
                            }),
                        });

                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            const msg = Object.values(data.errors || {}).flat()[0] || data.message || i18n.networkError;
                            window.showHabibaToast(msg, 'error');
                            return;
                        }

                        // Mise à jour instantanée de la ligne élève sans rechargement ni impression
                        if (row && data.student_row) {
                            const r = data.student_row;
                            const dueEl = row.querySelector('[data-stu-due]');
                            const paidEl = row.querySelector('[data-stu-paid]');
                            const balEl = row.querySelector('[data-stu-balance]');
                            const stEl = row.querySelector('[data-stu-status]');

                            if (dueEl) dueEl.textContent = fmtNum(r.net_due) + ' DA';
                            if (paidEl) paidEl.textContent = fmtNum(r.amount_paid) + ' DA';
                            if (balEl) {
                                if (r.balance > 0) {
                                    balEl.innerHTML = `<span class="text-orange-700">${fmtNum(r.balance)} DA</span>`;
                                } else if (r.advance_amount > 0) {
                                    balEl.innerHTML = `<div class="inline-flex flex-col items-start gap-0.5 leading-tight"><span class="inline-flex rounded-full border border-purple-200 bg-purple-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-purple-800">${escHtml(i18n.advance)}</span><span class="font-extrabold text-purple-700">+ ${fmtNum(r.advance_amount)} DA</span></div>`;
                                } else {
                                    balEl.innerHTML = '<span class="text-emerald-700">0 DA</span>';
                                }
                            }
                            if (stEl) {
                                if (r.advance_amount > 0) {
                                    stEl.innerHTML = `<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-purple-100 text-purple-800">${escHtml(i18n.credit)}</span>`;
                                } else if (r.status === 'paid') {
                                    stEl.innerHTML = `<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-green-100 text-green-800">${escHtml(i18n.paid)}</span>`;
                                } else {
                                    stEl.innerHTML = `<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-yellow-100 text-yellow-800">${escHtml(i18n.pending)}</span>`;
                                }
                            }
                        }

                        // Mise à jour des KPI globaux
                        if (data.kpis) {
                            const k = data.kpis;
                            const elStu = document.getElementById('stu-kpi-total-students');
                            const elDue = document.getElementById('stu-kpi-total-due');
                            const elCol = document.getElementById('stu-kpi-total-collected');
                            const elOut = document.getElementById('stu-kpi-total-outstanding');
                            const elPP = document.getElementById('stu-kpi-paid-pending');
                            const elRec = document.getElementById('recent-payments-total');

                            if (elStu) elStu.textContent = String(k.total_students);
                            if (elDue) elDue.textContent = fmtNum(k.total_estimated_revenue) + ' DA';
                            if (elCol) elCol.textContent = fmtNum(k.total_collected) + ' DA';
                            if (elOut) elOut.textContent = fmtNum(k.total_outstanding) + ' DA';
                            if (elPP) elPP.textContent = `${k.paid_count} / ${k.pending_count}`;
                            if (elRec && typeof k.total_recent_payments === 'number') {
                                elRec.textContent = String(k.total_recent_payments);
                            }
                        }

                        // Ajout immédiat en tête de l'historique des versements
                        if (data.history_entry) {
                            prependHistoryEntry(data.history_entry);
                        }

                        // Réinitialise la saisie et lie le reçu fraîchement créé au bouton "Imprimer reçu"
                        if (amountInput) amountInput.value = '';
                        row?.setAttribute('data-dirty', '0');

                        if (printBtn && data.ticket_url) {
                            printBtn.setAttribute('data-last-ticket-url', data.ticket_url);
                            printBtn.className = 'inline-flex min-h-[38px] w-full items-center justify-center gap-1 whitespace-nowrap rounded-lg border border-emerald-500 bg-emerald-50 px-2.5 py-1.5 text-xs font-extrabold text-emerald-900 hover:bg-emerald-100 transition cursor-pointer';
                        }

                        window.showHabibaToast(data.message || i18n.savedOk, 'success');
                    } catch (err) {
                        console.error(err);
                        window.showHabibaToast(i18n.networkError, 'error');
                    } finally {
                        if (saveBtn) {
                            saveBtn.disabled = false;
                            saveBtn.innerHTML = '<span>✓</span><span>' + escHtml(i18n.saveBtn) + '</span>';
                        }
                    }
                });

                printBtn?.addEventListener('click', () => {
                    const isDirty = row?.getAttribute('data-dirty') === '1';
                    const ticketUrl = printBtn.getAttribute('data-last-ticket-url') || '';

                    if (isDirty) {
                        window.showHabibaToast(i18n.saveFirst, 'warning');
                        saveBtn?.focus();
                        return;
                    }

                    if (!ticketUrl) {
                        window.showHabibaToast(i18n.noReceiptYet, 'warning');
                        return;
                    }

                    window.printThermalReceipt(ticketUrl);
                });
            });
        })();
    </script>
</x-layouts.admin>
