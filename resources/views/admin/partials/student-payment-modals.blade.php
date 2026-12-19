@php
    $isRtl = app()->getLocale() === 'ar';
    $paymentUpdateTemplate = route('admin.payments.update', ['payment' => '__ID__']);
    $paymentDeleteTemplate = route('admin.payments.destroy', ['payment' => '__ID__']);
@endphp

<!-- Tactile Modal: Modifier un paiement élève -->
<div id="editStudentPaymentModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeEditStudentPaymentModal()}">
    <div class="w-full max-w-xl rounded-2xl bg-white p-5 sm:p-6 shadow-2xl" onclick="event.stopPropagation()">
        <div class="mb-4 flex items-center justify-between border-b border-zinc-100 pb-3">
            <div>
                <h3 class="text-xl font-black text-zinc-900">{{ __('Modifier le paiement') }}</h3>
                <p id="edit-pay-subtitle" class="mt-0.5 text-sm font-bold text-emerald-700"></p>
            </div>
            <button type="button" onclick="closeEditStudentPaymentModal()" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 text-2xl font-bold cursor-pointer" aria-label="{{ __('Fermer') }}">×</button>
        </div>

        <!-- Aperçu dynamique du solde -->
        <div id="edit-pay-balance-preview" class="mb-4 grid grid-cols-3 gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-center text-xs">
            <div>
                <p class="font-bold uppercase text-zinc-500">{{ __('Montant dû') }}</p>
                <p id="edit-pay-due-val" class="mt-0.5 text-sm font-black text-zinc-900">0 DA</p>
            </div>
            <div>
                <p class="font-bold uppercase text-zinc-500">{{ __('Total versé (après)') }}</p>
                <p id="edit-pay-paid-val" class="mt-0.5 text-sm font-black text-emerald-700">0 DA</p>
            </div>
            <div>
                <p id="edit-pay-rem-label" class="font-bold uppercase text-zinc-500">{{ __('Reste à payer') }}</p>
                <p id="edit-pay-rem-val" class="mt-0.5 text-sm font-black text-amber-700">0 DA</p>
            </div>
        </div>

        <form id="editStudentPaymentForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="edit_pay_amount" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Montant versé (DA)') }} *</label>
                    <input id="edit_pay_amount" name="amount" type="number" min="1" max="100000000" step="1" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 text-base font-extrabold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                </div>
                <div>
                    <label for="edit_pay_sessions" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Séances payées') }} *</label>
                    <input id="edit_pay_sessions" name="sessions_purchased" type="number" min="0" max="500" step="1" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 text-base font-extrabold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                </div>
            </div>

            <input id="edit_pay_method" name="method" type="hidden" value="cash">

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="edit_pay_date" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Date de paiement') }} *</label>
                    <input id="edit_pay_date" name="paid_on" type="date" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 text-sm font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                </div>
                <div>
                    <label for="edit_pay_class" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Groupe concerné') }}</label>
                    <select id="edit_pay_class" name="class_id" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                        <option value="" data-price="0">{{ __('Général') }}</option>
                        @foreach($allClasses as $cls)
                            <option value="{{ $cls->id }}" data-price="{{ (int) ($cls->course?->price_per_session ?: $cls->course?->price ?: 0) }}">{{ $cls->display_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="edit_pay_reference" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Référence (Optionnel)') }}</label>
                    <input id="edit_pay_reference" name="reference" type="text" maxlength="120" class="w-full min-h-[44px] rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-sm text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                </div>
                <div>
                    <label for="edit_pay_notes" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Motif de correction / Note') }}</label>
                    <input id="edit_pay_notes" name="notes" type="text" maxlength="500" placeholder="{{ __('Ex: Erreur de saisie') }}" class="w-full min-h-[44px] rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-sm text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-2 border-t border-zinc-100">
                <button type="button" id="edit-pay-print-btn" onclick="printEditedStudentPaymentReceipt()" class="inline-flex min-h-[48px] items-center justify-center gap-1.5 rounded-xl border-2 border-zinc-300 bg-white px-4 text-sm font-extrabold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
                    <span>🖨️</span>
                    <span>{{ __('Imprimer reçu') }}</span>
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeEditStudentPaymentModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-4 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                    <button type="submit" class="min-h-[48px] rounded-xl bg-[#006A41] px-5 text-sm sm:text-base font-extrabold text-white hover:bg-[#034C3C] cursor-pointer">{{ __('Enregistrer') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tactile Modal: Confirmer suppression d'un paiement élève -->
<div id="deleteStudentPaymentModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeDeleteStudentPaymentModal()}">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
        <div class="flex items-start gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-100 text-red-700">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            </div>
            <div>
                <h3 class="text-xl font-black text-zinc-900">{{ __('Supprimer ce paiement ?') }}</h3>
                <p id="delete-pay-summary" class="mt-2 text-sm font-semibold text-zinc-700 leading-relaxed"></p>
                <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900">
                    {{ __('Le solde de l\'élève, la coloration des séances payées et les totaux de comptabilité seront immédiatement recalculés.') }}
                </p>
            </div>
        </div>

        <form id="deleteStudentPaymentForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteStudentPaymentModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
            <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Confirmer la suppression') }}</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const updateUrlTpl = @json($paymentUpdateTemplate);
        const deleteUrlTpl = @json($paymentDeleteTemplate);
        const ticketUrlTpl = @json(route('admin.payments.ticket', ['payment' => '__ID__', 'autoprint' => 0]));
        const saveBeforePrintMsg = @json(__('Veuillez d\'abord cliquer sur « Enregistrer » avant d\'imprimer le reçu.'));
        let editCtx = { totalDue: 0, totalPaid: 0, oldAmount: 0, ticketUrl: '', dirty: false };

        function updateEditBalancePreview() {
            const newAmt = Math.max(0, parseInt(document.getElementById('edit_pay_amount')?.value || '0', 10) || 0);
            const newTotalPaid = Math.max(0, editCtx.totalPaid - editCtx.oldAmount + newAmt);
            const rem = Math.max(0, editCtx.totalDue - newTotalPaid);
            const adv = Math.max(0, newTotalPaid - editCtx.totalDue);

            document.getElementById('edit-pay-due-val').textContent = editCtx.totalDue.toLocaleString() + ' DA';
            document.getElementById('edit-pay-paid-val').textContent = newTotalPaid.toLocaleString() + ' DA';

            const remLabel = document.getElementById('edit-pay-rem-label');
            const remVal = document.getElementById('edit-pay-rem-val');
            if (adv > 0) {
                remLabel.textContent = @json(__('Avance'));
                remLabel.className = 'inline-flex rounded-full border border-purple-200 bg-purple-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-purple-800';
                remVal.textContent = '+' + adv.toLocaleString() + ' DA';
                remVal.className = 'mt-1 text-sm font-black text-purple-700';
            } else {
                remLabel.textContent = @json(__('Reste à payer'));
                remLabel.className = 'font-bold uppercase text-zinc-500';
                remVal.textContent = rem.toLocaleString() + ' DA';
                remVal.className = 'mt-0.5 text-sm font-black ' + (rem > 0 ? 'text-amber-700' : 'text-emerald-700');
            }
        }

        function getEditClassUnitPrice() {
            const clsSelect = document.getElementById('edit_pay_class');
            const opt = clsSelect?.options[clsSelect.selectedIndex];
            return Math.max(0, parseInt(opt?.getAttribute('data-price') || '0', 10) || 0);
        }

        document.getElementById('edit_pay_amount')?.addEventListener('input', function () {
            editCtx.dirty = true;
            const unitPrice = getEditClassUnitPrice();
            const amt = Math.max(0, parseInt(this.value || '0', 10) || 0);
            if (unitPrice > 0) {
                document.getElementById('edit_pay_sessions').value = Math.floor(amt / unitPrice);
            }
            updateEditBalancePreview();
        });
        document.getElementById('edit_pay_sessions')?.addEventListener('input', function () {
            editCtx.dirty = true;
            const unitPrice = getEditClassUnitPrice();
            const sess = Math.max(0, parseInt(this.value || '0', 10) || 0);
            if (unitPrice > 0 && sess > 0) {
                document.getElementById('edit_pay_amount').value = Math.floor(sess * unitPrice);
            }
            updateEditBalancePreview();
        });
        document.getElementById('edit_pay_class')?.addEventListener('change', function () {
            editCtx.dirty = true;
            const unitPrice = getEditClassUnitPrice();
            const amt = Math.max(0, parseInt(document.getElementById('edit_pay_amount')?.value || '0', 10) || 0);
            if (unitPrice > 0 && amt > 0) {
                document.getElementById('edit_pay_sessions').value = Math.floor(amt / unitPrice);
            }
        });
        ['edit_pay_date', 'edit_pay_reference', 'edit_pay_notes'].forEach((fid) => {
            document.getElementById(fid)?.addEventListener('input', () => { editCtx.dirty = true; });
            document.getElementById(fid)?.addEventListener('change', () => { editCtx.dirty = true; });
        });

        window.printEditedStudentPaymentReceipt = function () {
            if (editCtx.dirty) {
                window.showHabibaToast?.(saveBeforePrintMsg, 'warning');
                return;
            }
            if (editCtx.ticketUrl) {
                window.printThermalReceipt?.(editCtx.ticketUrl);
            }
        };

        window.openEditStudentPaymentModal = function (btn) {
            const id = btn.getAttribute('data-id');
            const studentName = btn.getAttribute('data-student-name') || '';
            const amount = parseInt(btn.getAttribute('data-amount') || '0', 10) || 0;
            const sessions = parseInt(btn.getAttribute('data-sessions') || '0', 10) || 0;
            const paidOn = btn.getAttribute('data-paid-on') || '';
            const method = btn.getAttribute('data-method') || 'cash';
            const classId = btn.getAttribute('data-class-id') || '';
            const reference = btn.getAttribute('data-reference') || '';
            const notes = btn.getAttribute('data-notes') || '';
            const ticketUrl = btn.getAttribute('data-ticket-url') || ticketUrlTpl.replace('__ID__', id);

            editCtx = {
                totalDue: parseInt(btn.getAttribute('data-student-due') || '0', 10) || 0,
                totalPaid: parseInt(btn.getAttribute('data-student-paid') || '0', 10) || 0,
                oldAmount: amount,
                ticketUrl: ticketUrl,
                dirty: false,
            };

            document.getElementById('editStudentPaymentForm').action = updateUrlTpl.replace('__ID__', id);
            document.getElementById('edit-pay-subtitle').textContent = `${studentName} — REC-STU-${String(id).padStart(5, '0')}`;
            document.getElementById('edit_pay_amount').value = amount;
            document.getElementById('edit_pay_sessions').value = sessions;
            document.getElementById('edit_pay_date').value = paidOn;
            document.getElementById('edit_pay_method').value = method;
            document.getElementById('edit_pay_class').value = classId;
            document.getElementById('edit_pay_reference').value = reference;
            document.getElementById('edit_pay_notes').value = notes;

            updateEditBalancePreview();

            const modal = document.getElementById('editStudentPaymentModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeEditStudentPaymentModal = function () {
            const modal = document.getElementById('editStudentPaymentModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        window.openDeleteStudentPaymentModal = function (btn) {
            const id = btn.getAttribute('data-id');
            const studentName = btn.getAttribute('data-student-name') || '';
            const amount = parseInt(btn.getAttribute('data-amount') || '0', 10) || 0;
            const sessions = parseInt(btn.getAttribute('data-sessions') || '0', 10) || 0;
            const paidOn = btn.getAttribute('data-paid-on-display') || '';

            document.getElementById('deleteStudentPaymentForm').action = deleteUrlTpl.replace('__ID__', id);
            document.getElementById('delete-pay-summary').textContent =
                `${studentName} — ${amount.toLocaleString()} DA (${sessions} ${@json(__('séance(s)'))}) • ${paidOn}`;

            const modal = document.getElementById('deleteStudentPaymentModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeDeleteStudentPaymentModal = function () {
            const modal = document.getElementById('deleteStudentPaymentModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                window.closeEditStudentPaymentModal();
                window.closeDeleteStudentPaymentModal();
            }
        });
    })();
</script>
