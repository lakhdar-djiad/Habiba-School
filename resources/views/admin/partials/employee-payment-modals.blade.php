@php
    $isRtl = app()->getLocale() === 'ar';
    $empPayUpdateTpl = route('admin.employee-payments.record.update', ['employeePayment' => '__ID__']);
    $empPayDeleteTpl = route('admin.employee-payments.record.destroy', ['employeePayment' => '__ID__']);
@endphp

<!-- Tactile Modal: Modifier un règlement enseignant -->
<div id="editEmployeePaymentModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeEditEmployeePaymentModal()}">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 sm:p-6 shadow-2xl" onclick="event.stopPropagation()">
        <div class="mb-4 flex items-center justify-between border-b border-zinc-100 pb-3">
            <div>
                <h3 class="text-xl font-black text-zinc-900">{{ __('Modifier le règlement') }}</h3>
                <p id="edit-emp-pay-ref" class="mt-0.5 text-xs font-bold text-emerald-700"></p>
            </div>
            <button type="button" onclick="closeEditEmployeePaymentModal()" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 text-2xl font-bold cursor-pointer">×</button>
        </div>

        <form id="editEmployeePaymentForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label for="edit_emp_amount" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Montant versé (DA)') }} *</label>
                <input id="edit_emp_amount" name="amount_paid" type="number" min="1" max="100000000" step="1" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 text-base font-extrabold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
            </div>

            <div>
                <label for="edit_emp_notes" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Motif de correction / Note') }}</label>
                <textarea id="edit_emp_notes" name="notes" rows="2" maxlength="1000" placeholder="{{ __('Ex: Erreur de saisie') }}" class="w-full rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 py-2 text-sm text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-zinc-100">
                <button type="button" onclick="closeEditEmployeePaymentModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" class="min-h-[48px] rounded-xl bg-[#006A41] px-5 text-base font-extrabold text-white hover:bg-[#034C3C] cursor-pointer">{{ __('Enregistrer') }}</button>
            </div>
        </form>
    </div>
</div>

<!-- Tactile Modal: Supprimer un règlement enseignant -->
<div id="deleteEmployeePaymentModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeDeleteEmployeePaymentModal()}">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
        <h3 class="text-xl font-black text-zinc-900">{{ __('Supprimer ce règlement enseignant ?') }}</h3>
        <p id="delete-emp-pay-summary" class="mt-2 text-sm font-bold text-zinc-700"></p>
        <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900">
            {{ __('Le reste à payer de l\'enseignant et les totaux de comptabilité seront recalculés automatiquement.') }}
        </p>

        <form id="deleteEmployeePaymentForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteEmployeePaymentModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
            <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Confirmer la suppression') }}</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const updateTpl = @json($empPayUpdateTpl);
        const deleteTpl = @json($empPayDeleteTpl);

        window.openEditEmployeePaymentModal = function (btn) {
            const id = btn.getAttribute('data-id');
            document.getElementById('editEmployeePaymentForm').action = updateTpl.replace('__ID__', id);
            document.getElementById('edit-emp-pay-ref').textContent = `REC-EMP-${String(id).padStart(5, '0')}`;
            document.getElementById('edit_emp_amount').value = btn.getAttribute('data-amount') || '0';
            document.getElementById('edit_emp_notes').value = btn.getAttribute('data-notes') || '';

            const modal = document.getElementById('editEmployeePaymentModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeEditEmployeePaymentModal = function () {
            const modal = document.getElementById('editEmployeePaymentModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        window.openDeleteEmployeePaymentModal = function (btn) {
            const id = btn.getAttribute('data-id');
            const teacherName = btn.getAttribute('data-teacher') || '';
            const amount = parseInt(btn.getAttribute('data-amount') || '0', 10) || 0;
            const dateStr = btn.getAttribute('data-date') || '';

            document.getElementById('deleteEmployeePaymentForm').action = deleteTpl.replace('__ID__', id);
            document.getElementById('delete-emp-pay-summary').textContent = `${teacherName} — ${amount.toLocaleString()} DA (${dateStr})`;

            const modal = document.getElementById('deleteEmployeePaymentModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeDeleteEmployeePaymentModal = function () {
            const modal = document.getElementById('deleteEmployeePaymentModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                window.closeEditEmployeePaymentModal();
                window.closeDeleteEmployeePaymentModal();
            }
        });
    })();
</script>
