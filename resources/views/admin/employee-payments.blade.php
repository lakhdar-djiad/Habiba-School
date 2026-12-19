<x-layouts.admin :title="__('Paiements Enseignants')" :user="auth()->user()" :current-route="'admin.employee-payments.index'">
    <div class="mx-auto w-full max-w-7xl space-y-8">
        <section class="space-y-3">
            <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl" style="color: #1A1B22; letter-spacing: -1.2px;">{{ __('Paiements des Enseignants') }}</h1>
            <p class="max-w-3xl text-base leading-7" style="color: #444653;">
                {{ __('Calcul automatique des rémunérations des enseignants au pourcentage selon les présences validées des élèves.') }}
            </p>
        </section>

        @if(session('success'))
            <div class="rounded-xl border px-4 py-3 text-sm font-semibold" style="background-color: #D1FAE5; border-color: #A7F3D0; color: #065F46;">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border px-4 py-3" style="background-color: #FEF2F2; border-color: #FECACA; color: #991B1B;">
                <ul class="list-disc space-y-1 pl-5 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="relative overflow-hidden rounded-2xl p-6 text-white" style="background: #2D8C5E; box-shadow: 0px 20px 25px -5px rgba(26, 27, 34, 0.04), 0px 8px 10px -6px rgba(26, 27, 34, 0.04); min-height: 158px;">
                <p class="text-xs font-bold uppercase tracking-[1.2px]">{{ __('Total des Enseignants') }}</p>
                <p id="emp-kpi-total-employees" class="mt-3 text-5xl font-black leading-none">{{ $totals['total_employees'] }}</p>
                <p class="mt-5 text-sm font-semibold">{{ __('Enseignants enregistrés') }}</p>
                <div class="pointer-events-none absolute -bottom-6 right-3 h-16 w-16 rounded-full border border-white/30"></div>
            </article>

            <article class="rounded-2xl border p-5" style="background: #FFFFFF; border-color: rgba(196, 197, 213, 0.1); box-shadow: 0px 20px 25px -5px rgba(26, 27, 34, 0.04), 0px 8px 10px -6px rgba(26, 27, 34, 0.04); min-height: 158px;">
                <p class="text-sm" style="color: #444653;">{{ __('Total Parts Calculées') }}</p>
                <p id="emp-kpi-total-salaries" class="mt-2 text-3xl font-extrabold" style="color: #1A1B22;">{{ number_format($totals['total_salaries']) }} DA</p>
                <p class="mt-3 text-sm" style="color: #64748B;">{{ __('Montant dû aux enseignants') }}</p>
            </article>

            <article class="rounded-2xl border p-5" style="background: #FFFFFF; border-color: rgba(196, 197, 213, 0.1); box-shadow: 0px 20px 25px -5px rgba(26, 27, 34, 0.04), 0px 8px 10px -6px rgba(26, 27, 34, 0.04); min-height: 158px;">
                <p class="text-sm" style="color: #444653;">{{ __('Total Déjà Versé') }}</p>
                <p id="emp-kpi-total-paid" class="mt-2 text-3xl font-extrabold" style="color: #15803D;">{{ number_format($totals['total_paid']) }} DA</p>
                <p class="mt-3 text-sm" style="color: #64748B;">{{ __('Versements enregistrés') }}</p>
            </article>

            <article class="rounded-2xl border p-5" style="background: #FFFFFF; border-color: rgba(196, 197, 213, 0.1); box-shadow: 0px 20px 25px -5px rgba(26, 27, 34, 0.04), 0px 8px 10px -6px rgba(26, 27, 34, 0.04); min-height: 158px;">
                <p class="text-sm" style="color: #444653;">{{ __('Reste Total à Payer') }}</p>
                <p id="emp-kpi-total-remaining" class="mt-2 text-3xl font-extrabold" style="color: #B45309;">{{ number_format($totals['total_remaining']) }} DA</p>
                <p class="mt-3 text-sm" style="color: #64748B;">{{ __('Solde impayé global') }}</p>
            </article>
        </section>

        <section class="rounded-2xl border p-4" style="background: #FFFFFF; border-color: rgba(196, 197, 213, 0.12); box-shadow: 0px 20px 25px -5px rgba(26, 27, 34, 0.04), 0px 8px 10px -6px rgba(26, 27, 34, 0.04);">
            <form method="GET" action="{{ route('admin.employee-payments.index') }}" class="grid gap-3 md:grid-cols-3">
                <div>
                    <label for="search" class="mb-1 block text-xs font-bold uppercase tracking-[1px]" style="color: #444653;">{{ __('Recherche') }}</label>
                    <input id="search" name="search" value="{{ $search }}" type="text" placeholder="{{ __('Nom, email, ou téléphone') }}" class="w-full rounded-lg border px-3 py-2 text-sm" style="background: #F8FAFC; border-color: rgba(196, 197, 213, 0.3);">
                </div>

                <div>
                    <label for="status" class="mb-1 block text-xs font-bold uppercase tracking-[1px]" style="color: #444653;">{{ __('Statut de paiement') }}</label>
                    <select id="status" name="status" class="w-full rounded-lg border px-3 py-2 text-sm" style="background: #F8FAFC; border-color: rgba(196, 197, 213, 0.3);">
                        <option value="all" @selected($status === 'all')>{{ __('Tous') }}</option>
                        <option value="paid" @selected($status === 'paid')>{{ __('Réglés') }}</option>
                        <option value="partial" @selected($status === 'partial')>{{ __('Partiels') }}</option>
                        <option value="unpaid" @selected($status === 'unpaid')>{{ __('Non réglés') }}</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-bold text-white cursor-pointer" style="background: #2D8C5E;">{{ __('Appliquer') }}</button>
                    <a href="{{ route('admin.employee-payments.index') }}" class="rounded-lg border px-4 py-2 text-sm font-semibold" style="border-color: rgba(196, 197, 213, 0.3); color: #444653;">{{ __('Réinitialiser') }}</a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl" style="background: #FFFFFF; box-shadow: 0px 20px 25px -5px rgba(26, 27, 34, 0.04), 0px 8px 10px -6px rgba(26, 27, 34, 0.04);">
            @if($rows->isEmpty())
                <div class="p-12 text-center">
                    <p class="text-lg font-semibold" style="color: #1A1B22;">{{ __('Aucun paiement enseignant trouvé') }}</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr style="background: #F4F2FC;">
                                <th class="px-3 py-3.5 text-left text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Enseignant') }}</th>
                                <th class="px-2 py-3.5 text-center text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Séances') }}</th>
                                <th class="px-2 py-3.5 text-right text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Revenu') }}</th>
                                <th class="px-2 py-3.5 text-center text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('%') }}</th>
                                <th class="px-2 py-3.5 text-right text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Part Prof') }}</th>
                                <th class="px-2 py-3.5 text-center text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Versement') }}</th>
                                <th class="px-2 py-3.5 text-right text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Reste') }}</th>
                                <th class="px-2 py-3.5 text-center text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Statut') }}</th>
                                <th class="px-3 py-3.5 text-right text-xs font-bold uppercase tracking-wide" style="color: #444653;">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $row)
                                @php
                                    $employee = $row['employee'];
                                    $formId = 'employee-payment-'.$employee->id;
                                    $latestTicketUrl = !empty($row['latest_payment_id'])
                                        ? route('admin.employee-payments.ticket', ['employeePayment' => $row['latest_payment_id'], 'autoprint' => 0])
                                        : '';
                                    $statusStyles = [
                                        'paid' => 'background: #DCFCE7; color: #166534;',
                                        'partial' => 'background: #FEF3C7; color: #92400E;',
                                        'unpaid' => 'background: #FEE2E2; color: #991B1B;',
                                        'pending' => 'background: #E0E7FF; color: #3730A3;',
                                    ];
                                    $statusLabels = [
                                        'paid' => __('Réglé'),
                                        'partial' => __('Partiel'),
                                        'unpaid' => __('Non réglé'),
                                        'pending' => __('En attente'),
                                    ];
                                @endphp
                                <tr id="emp-row-{{ $employee->id }}" data-employee-row="{{ $employee->id }}" data-dirty="0" class="border-t" style="border-color: rgba(196, 197, 213, 0.1);">
                                    <td class="px-3 py-3 max-w-[12.5rem]">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold" style="background: #DBEAFE; color: #2D8C5E;">{{ $employee->initials() }}</span>
                                            <div class="min-w-0">
                                                <p class="font-bold leading-5 truncate" style="color: #1A1B22;" title="{{ $employee->name }}">{{ $employee->name }}</p>
                                                @if($employee->phone)
                                                    <p class="text-[11px] truncate" style="color: #64748B;">{{ $employee->phone }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-2 py-3 text-center font-bold text-zinc-700 whitespace-nowrap">
                                        {{ $row['total_sessions'] }}
                                    </td>
                                    <td class="px-2 py-3 text-right font-bold text-zinc-800 whitespace-nowrap">
                                        {{ number_format($row['total_revenue']) }} DA
                                    </td>
                                    {{-- Commission strictement en lecture seule (modifiable dans la page Enseignants) --}}
                                    <td class="px-2 py-3 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-extrabold text-emerald-800"
                                            title="{{ __('Modifiable depuis la page Enseignants') }}"
                                        >
                                            {{ $row['commission_percentage'] }} %
                                        </span>
                                    </td>
                                    <td class="px-2 py-3 text-right font-black text-emerald-800 whitespace-nowrap">
                                        {{ number_format($row['expected_salary']) }} DA
                                    </td>
                                    <td class="px-2 py-3 text-center">
                                        <input
                                            form="{{ $formId }}"
                                            name="amount_paid"
                                            type="number"
                                            min="0"
                                            max="100000000"
                                            step="1"
                                            value="0"
                                            placeholder="0"
                                            data-emp-amount-input
                                            class="w-24 min-h-[42px] rounded-lg border px-2 py-1 text-sm font-bold text-emerald-700 bg-zinc-50 focus:bg-white focus:border-[#006A41] outline-none"
                                            style="border-color: rgba(196, 197, 213, 0.45);"
                                        >
                                        <p class="mt-0.5 text-[11px] text-zinc-500 whitespace-nowrap">
                                            {{ __('Versé') }}: <span data-emp-paid-val>{{ number_format($row['amount_paid']) }}</span>
                                        </p>
                                    </td>
                                    <td class="px-2 py-3 text-right font-bold whitespace-nowrap" style="color: #B45309;">
                                        <span data-emp-remaining-val>{{ number_format($row['remaining']) }} DA</span>
                                    </td>
                                    <td class="px-2 py-3 text-center whitespace-nowrap">
                                        <span data-emp-status-badge class="inline-flex rounded-full px-2 py-1 text-xs font-bold" style="{{ $statusStyles[$row['status']] ?? $statusStyles['pending'] }}">
                                            {{ $statusLabels[$row['status']] ?? $row['status'] }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <form
                                                id="{{ $formId }}"
                                                method="POST"
                                                action="{{ route('admin.employee-payments.update', $employee) }}"
                                                data-emp-payment-form
                                                data-employee-id="{{ $employee->id }}"
                                                class="flex flex-col gap-1 min-w-[122px]"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $status }}">
                                                <input type="hidden" name="search" value="{{ $search }}">
                                                <button
                                                    type="submit"
                                                    data-emp-save-btn
                                                    class="inline-flex min-h-[38px] w-full items-center justify-center gap-1 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-extrabold text-white bg-[#006A41] hover:bg-[#034C3C] transition cursor-pointer shadow-xs"
                                                >
                                                    <span>✓</span>
                                                    <span>{{ __('Enregistrer') }}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    data-emp-print-btn
                                                    data-last-ticket-url="{{ $latestTicketUrl }}"
                                                    class="inline-flex min-h-[38px] w-full items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-xs font-extrabold transition cursor-pointer {{ $latestTicketUrl !== '' ? 'border-zinc-300 bg-white text-zinc-800 hover:bg-zinc-100' : 'border-dashed border-zinc-300 bg-zinc-50 text-zinc-500 hover:bg-zinc-100' }}"
                                                >
                                                    <span>🖨️</span>
                                                    <span>{{ __('Imprimer reçu') }}</span>
                                                </button>
                                            </form>
                                            <a
                                                href="{{ route('admin.employee-payment.show', $employee) }}"
                                                class="inline-flex min-h-[44px] items-center rounded-lg border px-2.5 py-2 text-xs font-bold hover:bg-zinc-50"
                                                style="border-color: rgba(196, 197, 213, 0.35); color: #444653;"
                                            >
                                                {{ __('Détails') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const statusStyles = {
                paid: 'background: #DCFCE7; color: #166534;',
                partial: 'background: #FEF3C7; color: #92400E;',
                unpaid: 'background: #FEE2E2; color: #991B1B;',
                pending: 'background: #E0E7FF; color: #3730A3;',
            };
            const i18n = {
                saveFirst: @json(__('Veuillez d\'abord cliquer sur « Enregistrer » avant d\'imprimer le reçu.')),
                noReceiptYet: @json(__('Aucun paiement enregistré pour cet enseignant. Enregistrez d\'abord un versement.')),
                invalidAmount: @json(__('Veuillez saisir un montant supérieur à 0 DA avant d\'enregistrer.')),
                savedOk: @json(__('Paiement enseignant enregistré avec succès ✓')),
                saving: @json(__('Enregistrement...')),
                saveBtn: @json(__('Enregistrer')),
                networkError: @json(__('Erreur de connexion. Réessayez.')),
            };

            const fmtNum = (n) => Number(n || 0).toLocaleString('en-US');

            document.querySelectorAll('form[data-emp-payment-form]').forEach((form) => {
                const empId = form.getAttribute('data-employee-id');
                const row = document.getElementById('emp-row-' + empId);
                const amountInput = document.querySelector('input[form="' + form.id + '"][data-emp-amount-input]');
                const saveBtn = form.querySelector('[data-emp-save-btn]');
                const printBtn = form.querySelector('[data-emp-print-btn]');

                const setPrintReadyVisual = (hasUrl, highlight) => {
                    if (!printBtn) return;
                    if (hasUrl) {
                        printBtn.className = 'inline-flex min-h-[38px] w-full items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-xs font-extrabold transition cursor-pointer ' +
                            (highlight ? 'border-emerald-500 bg-emerald-50 text-emerald-900 hover:bg-emerald-100' : 'border-zinc-300 bg-white text-zinc-800 hover:bg-zinc-100');
                    } else {
                        printBtn.className = 'inline-flex min-h-[38px] w-full items-center justify-center gap-1 whitespace-nowrap rounded-lg border border-dashed border-zinc-300 bg-zinc-50 px-2.5 py-1.5 text-xs font-extrabold text-zinc-500 hover:bg-zinc-100 transition cursor-pointer';
                    }
                };

                amountInput?.addEventListener('input', () => {
                    const val = parseInt(amountInput.value || '0', 10) || 0;
                    row?.setAttribute('data-dirty', val > 0 ? '1' : '0');
                });

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const amount = parseInt(amountInput?.value || '0', 10) || 0;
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
                                _method: 'PATCH',
                                amount_paid: amount,
                                status: form.querySelector('input[name="status"]')?.value || 'all',
                                search: form.querySelector('input[name="search"]')?.value || '',
                            }),
                        });

                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            const msg = Object.values(data.errors || {}).flat()[0] || data.message || i18n.networkError;
                            window.showHabibaToast(msg, 'error');
                            return;
                        }

                        // Mise à jour instantanée de la ligne sans ouvrir d'onglet ni imprimer
                        if (row && data.row) {
                            const paidEl = row.querySelector('[data-emp-paid-val]');
                            const remEl = row.querySelector('[data-emp-remaining-val]');
                            const badgeEl = row.querySelector('[data-emp-status-badge]');
                            if (paidEl) paidEl.textContent = fmtNum(data.row.amount_paid);
                            if (remEl) remEl.textContent = fmtNum(data.row.remaining) + ' DA';
                            if (badgeEl) {
                                badgeEl.textContent = data.row.status_label;
                                badgeEl.setAttribute('style', statusStyles[data.row.status] || statusStyles.pending);
                            }
                        }

                        // Mise à jour des KPI globaux
                        if (data.totals) {
                            const elEmp = document.getElementById('emp-kpi-total-employees');
                            const elSal = document.getElementById('emp-kpi-total-salaries');
                            const elPaid = document.getElementById('emp-kpi-total-paid');
                            const elRem = document.getElementById('emp-kpi-total-remaining');
                            if (elEmp) elEmp.textContent = String(data.totals.total_employees);
                            if (elSal) elSal.textContent = fmtNum(data.totals.total_salaries) + ' DA';
                            if (elPaid) elPaid.textContent = fmtNum(data.totals.total_paid) + ' DA';
                            if (elRem) elRem.textContent = fmtNum(data.totals.total_remaining) + ' DA';
                        }

                        // Réinitialise le champ et lie immédiatement le reçu fraîchement créé
                        if (amountInput) amountInput.value = '0';
                        row?.setAttribute('data-dirty', '0');
                        if (printBtn && data.ticket_url) {
                            printBtn.setAttribute('data-last-ticket-url', data.ticket_url);
                            setPrintReadyVisual(true, true);
                        }

                        window.showHabibaToast(data.message || i18n.savedOk, 'success');
                    } catch (err) {
                        console.error(err);
                        window.showHabibaToast(i18n.networkError, 'error');
                    } finally {
                        if (saveBtn) {
                            saveBtn.disabled = false;
                            saveBtn.innerHTML = '<span>✓</span><span>' + i18n.saveBtn + '</span>';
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
