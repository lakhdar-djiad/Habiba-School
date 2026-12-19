@php
    $isRtl = app()->getLocale() === 'ar';
    $excursionUpdateTpl = route('admin.excursions.update', ['excursion' => '__ID__']);
    $excursionDeleteTpl = route('admin.excursions.destroy', ['excursion' => '__ID__']);
@endphp

<!-- Tactile Modal: Modifier une Excursion -->
<div id="editExcursionModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeEditExcursionModal()}">
    <div class="w-full max-w-xl rounded-2xl bg-white p-5 sm:p-6 shadow-2xl" onclick="event.stopPropagation()">
        <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 class="text-xl font-black text-slate-900">{{ __('Modifier l\'excursion') }}</h2>
            <button type="button" onclick="closeEditExcursionModal()" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 text-2xl font-bold cursor-pointer" aria-label="{{ __('Fermer') }}">×</button>
        </div>

        <form id="editExcursionForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label for="edit_exc_name" class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Nom de l\'excursion *') }}</label>
                <input id="edit_exc_name" type="text" name="name" required class="w-full min-h-[48px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3.5 text-base font-bold text-slate-900 outline-none focus:border-[#006A41] focus:bg-white">
            </div>

            <div>
                <label for="edit_exc_destination" class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Destination *') }}</label>
                <input id="edit_exc_destination" type="text" name="destination" required class="w-full min-h-[48px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3.5 text-base font-bold text-slate-900 outline-none focus:border-[#006A41] focus:bg-white">
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="edit_exc_date" class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Date *') }}</label>
                    <input id="edit_exc_date" type="date" name="date" required class="w-full min-h-[48px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3.5 text-base font-bold text-slate-900 outline-none focus:border-[#006A41] focus:bg-white">
                </div>
                <div>
                    <label for="edit_exc_price" class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Tarif / billet par élève (DA) *') }}</label>
                    <input id="edit_exc_price" type="number" name="price" min="0" max="100000000" step="1" required class="w-full min-h-[48px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3.5 text-base font-extrabold text-slate-900 outline-none focus:border-[#006A41] focus:bg-white">
                </div>
            </div>

            <!-- Options d'impact tarifaire si l'excursion a déjà des inscrits -->
            <div id="edit-exc-price-mode-box" class="hidden rounded-xl border-2 border-amber-200 bg-amber-50/80 p-3.5 space-y-2.5">
                <p id="edit-exc-price-mode-title" class="text-xs font-extrabold text-amber-950"></p>
                <label class="flex items-start gap-2.5 cursor-pointer text-sm font-semibold text-slate-800">
                    <input type="radio" name="price_mode" value="new_only" checked class="mt-0.5 h-5 w-5 text-[#006A41]">
                    <span>{{ __('Appliquer aux nouveaux inscrits uniquement (conserver le tarif actuel pour les inscrits existants)') }}</span>
                </label>
                <label class="flex items-start gap-2.5 cursor-pointer text-sm font-semibold text-slate-800">
                    <input type="radio" name="price_mode" value="recalculate_all" class="mt-0.5 h-5 w-5 text-[#006A41]">
                    <span>{{ __('Recalculer le tarif et le reste à payer de tous les inscrits existants (les montants déjà encaissés restent conservés)') }}</span>
                </label>
            </div>

            <div>
                <label for="edit_exc_details" class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Détails (Optionnel)') }}</label>
                <textarea id="edit_exc_details" name="details" rows="3" class="w-full rounded-xl border-2 border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 outline-none focus:border-[#006A41] focus:bg-white"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeEditExcursionModal()" class="min-h-[48px] rounded-xl border-2 border-slate-200 px-5 text-sm font-extrabold text-slate-700 hover:bg-slate-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" class="min-h-[48px] rounded-xl bg-[#006A41] px-5 text-base font-extrabold text-white hover:bg-[#034C3C] cursor-pointer">{{ __('Enregistrer') }}</button>
            </div>
        </form>
    </div>
</div>

<!-- Tactile Modal: Confirmer la suppression d'une Excursion -->
<div id="deleteExcursionModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeDeleteExcursionModal()}">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
        <div class="flex items-start gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-100 text-red-700">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900">{{ __('Supprimer cette excursion ?') }}</h3>
                <p id="delete-exc-name" class="mt-1.5 text-base font-extrabold text-slate-800"></p>
                <p id="delete-exc-warning" class="mt-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs font-bold text-red-800 leading-relaxed"></p>
            </div>
        </div>

        <form id="deleteExcursionForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteExcursionModal()" class="min-h-[48px] rounded-xl border-2 border-slate-200 px-5 text-sm font-extrabold text-slate-700 hover:bg-slate-50 cursor-pointer">{{ __('Annuler') }}</button>
            <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Confirmer la suppression') }}</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const updateTpl = @json($excursionUpdateTpl);
        const deleteTpl = @json($excursionDeleteTpl);
        let editExcOriginalPrice = 0;
        let editExcParticipantsCount = 0;

        function refreshPriceModeVisibility() {
            const box = document.getElementById('edit-exc-price-mode-box');
            const title = document.getElementById('edit-exc-price-mode-title');
            const currentVal = parseInt(document.getElementById('edit_exc_price')?.value || '0', 10) || 0;
            const show = editExcParticipantsCount > 0 && currentVal !== editExcOriginalPrice;
            if (box) box.classList.toggle('hidden', !show);
            if (show && title) {
                title.textContent = `${editExcParticipantsCount} ${@json(__('inscrit(s) déjà enregistré(s) sur cette excursion :'))}`;
            }
        }

        document.getElementById('edit_exc_price')?.addEventListener('input', refreshPriceModeVisibility);

        window.openEditExcursionModal = function (btn) {
            const id = btn.getAttribute('data-id');
            editExcOriginalPrice = parseInt(btn.getAttribute('data-price') || '0', 10) || 0;
            editExcParticipantsCount = parseInt(btn.getAttribute('data-participants-count') || '0', 10) || 0;

            document.getElementById('editExcursionForm').action = updateTpl.replace('__ID__', id);
            document.getElementById('edit_exc_name').value = btn.getAttribute('data-name') || '';
            document.getElementById('edit_exc_destination').value = btn.getAttribute('data-destination') || '';
            document.getElementById('edit_exc_date').value = btn.getAttribute('data-date') || '';
            document.getElementById('edit_exc_price').value = editExcOriginalPrice;
            document.getElementById('edit_exc_details').value = btn.getAttribute('data-details') || '';

            const defaultRadio = document.querySelector('#editExcursionForm input[name="price_mode"][value="new_only"]');
            if (defaultRadio) defaultRadio.checked = true;
            refreshPriceModeVisibility();

            const modal = document.getElementById('editExcursionModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeEditExcursionModal = function () {
            const modal = document.getElementById('editExcursionModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        window.openDeleteExcursionModal = function (btn) {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name') || '';
            const count = parseInt(btn.getAttribute('data-participants-count') || '0', 10) || 0;
            const revenue = parseInt(btn.getAttribute('data-revenue') || '0', 10) || 0;
            const expenses = parseInt(btn.getAttribute('data-expenses') || '0', 10) || 0;

            document.getElementById('deleteExcursionForm').action = deleteTpl.replace('__ID__', id);
            document.getElementById('delete-exc-name').textContent = name;

            const tpl = @json(__('Cette excursion compte :count inscrit(s) et :revenue DA encaissés (:expenses DA de dépenses). La suppression effacera aussi toutes ses inscriptions et mettra à jour la comptabilité.'));
            document.getElementById('delete-exc-warning').textContent = tpl
                .replace(':count', count)
                .replace(':revenue', revenue.toLocaleString())
                .replace(':expenses', expenses.toLocaleString());

            const modal = document.getElementById('deleteExcursionModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeDeleteExcursionModal = function () {
            const modal = document.getElementById('deleteExcursionModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                window.closeEditExcursionModal();
                window.closeDeleteExcursionModal();
            }
        });
    })();
</script>
