<x-layouts.admin :title="__('Gestion des Étudiants')" :current-route="'admin.students.index'">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight md:text-4xl text-zinc-800 leading-tight">
                {{ __('Gestion des Étudiants') }}
            </h1>
            <p class="mt-2 text-base text-zinc-500">
                {{ __('Suivi des présences, des paiements et des crédits de séances par étudiant.') }}
            </p>
        </div>

        <button
            type="button"
            onclick="openCreateStudentModal()"
            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90 cursor-pointer bg-[#006A41]"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>{{ __('+ Nouvel Élève') }}</span>
        </button>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold bg-green-50 border-green-200 text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-xl border px-4 py-3 bg-red-50 border-red-200 text-red-800">
            <ul class="list-disc space-y-1 pl-5 text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Search filter -->
    <div class="mb-4 rounded-2xl border border-zinc-200 p-4 bg-white shadow-xs">
        <form method="GET" action="{{ route('admin.students.index') }}" class="flex items-center gap-2">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="{{ __('Rechercher par nom ou email') }}..."
                class="w-full max-w-md rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none bg-zinc-50 focus:bg-white focus:ring-2 focus:ring-[#006A41]"
            >
            <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] transition">
                {{ __('Filtrer') }}
            </button>
            @if($search)
                <a href="{{ route('admin.students.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50">
                    {{ __('Réinitialiser') }}
                </a>
            @endif
        </form>
    </div>

    <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm">
        @if($students->isEmpty())
            <div class="p-12 text-center text-zinc-450">
                <p class="text-lg font-semibold">{{ __('Aucun étudiant trouvé') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 text-zinc-500">
                        <tr class="border-b border-zinc-200">
                            <th class="px-6 py-4 text-left font-semibold">{{ __('Étudiant') }}</th>
                            <th class="px-6 py-4 text-center font-semibold">{{ __('Séances assistées') }}</th>
                            <th class="px-6 py-4 text-center font-semibold">{{ __('Séances payées') }}</th>
                            <th class="px-6 py-4 text-center font-semibold">{{ __('Séances impayées') }}</th>
                            <th class="px-6 py-4 text-right font-semibold">{{ __('Reste à Payer') }}</th>
                            <th class="px-6 py-4 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $financials = $studentFinancials[$student->id] ?? $student->calculateStudentFinancials();
                            @endphp
                            <tr class="border-b border-zinc-100 hover:bg-zinc-50/50">
                                <td class="px-6 py-5">
                                    <p class="font-bold text-zinc-800 leading-tight">{{ $student->name }}</p>
                                    <p class="text-xs text-zinc-500 font-medium mt-0.5">Né(e) le : {{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d/m/Y') : '--' }} {{ $student->phone ? '• '.$student->phone : '' }}</p>
                                </td>
                                <td class="px-6 py-5 text-center font-semibold text-zinc-700">
                                    {{ $financials['attended_sessions'] }}
                                </td>
                                <td class="px-6 py-5 text-center font-semibold text-emerald-600">
                                    {{ $financials['paid_sessions'] }}
                                </td>
                                <td class="px-6 py-5 text-center font-semibold">
                                    @if($financials['unpaid_sessions'] > 0)
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold bg-red-100 text-red-800">
                                            {{ $financials['unpaid_sessions'] }} impayée(s)
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold bg-green-100 text-green-800">
                                            À jour
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-5 text-right font-semibold">
                                    @if($financials['remaining_due_amount'] > 0)
                                        <p class="text-orange-700 font-bold">{{ number_format($financials['remaining_due_amount']) }} DA <span class="text-xs font-normal">Restant</span></p>
                                    @elseif($financials['advance_amount'] > 0)
                                        <p class="text-purple-700 font-bold">+ {{ number_format($financials['advance_amount']) }} DA <span class="text-xs font-normal">d'Avance</span></p>
                                    @else
                                        <p class="text-emerald-700 font-bold">Soldé (0 DA)</p>
                                    @endif
                                    <p class="text-xs text-zinc-400 mt-0.5">Total Payé: {{ number_format($financials['total_paid_amount']) }} DA</p>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex justify-end items-center gap-2">
                                        <a
                                            href="{{ route('admin.students.show', $student) }}"
                                            class="inline-flex items-center gap-1 text-xs font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 px-2.5 py-1.5 rounded-lg border border-zinc-200"
                                            title="{{ __('Historique / Fiche') }}"
                                        >
                                            <span>📋 {{ __('Fiche') }}</span>
                                        </a>

                                        <button
                                            type="button"
                                            onclick="openEnrollModal(this)"
                                            data-id="{{ $student->id }}"
                                            data-name="{{ addslashes($student->name) }}"
                                            data-enrolled='{{ json_encode($student->enrolledClasses->map(fn($c) => ['id' => $c->id, 'display_name' => $c->display_name, 'status' => ($c->pivot?->status === \App\Models\CourseClass::ENROLLMENT_STOPPED) ? 'stopped' : 'active'])->values()) }}'
                                            class="inline-flex items-center gap-1 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 px-2.5 py-1.5 rounded-lg border border-blue-200"
                                            title="{{ __('Affecter à un groupe') }}"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v6m3-3h-6m-6 8a6 6 0 1112 0H3zm6-10a4 4 0 100-8 4 4 0 000 8z"/></svg>
                                            {{ __('Groupe') }}
                                        </button>

                                        <button
                                            type="button"
                                            onclick="openEditAccountModal(this)"
                                            data-id="{{ $student->id }}"
                                            data-name="{{ $student->name }}"
                                            data-email="{{ $student->email }}"
                                            data-phone="{{ $student->phone }}"
                                            data-sessions-left="{{ $student->sessions_left }}"
                                            data-date-of-birth="{{ optional($student->date_of_birth)->format('Y-m-d') }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition hover:bg-zinc-100 text-zinc-500"
                                            title="{{ __('Modifier') }}"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>

                                        <button
                                            type="button"
                                            onclick="openDeleteStudentModal(this)"
                                            data-id="{{ $student->id }}"
                                            data-name="{{ $student->name }}"
                                            data-groups-count="{{ $student->enrolledClasses->count() }}"
                                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-red-200 bg-red-50/60 text-red-700 transition hover:bg-red-100 cursor-pointer"
                                            title="{{ __('Supprimer') }}"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12M9 7V4h6v3m-7 4v6m4-6v6m5 4H7a2 2 0 01-2-2V7h14v12a2 2 0 01-2 2z"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-zinc-200">
                {{ $students->links() }}
            </div>
        @endif
    </section>

    <!-- Create Student Modal -->
    <div id="createStudentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeCreateStudentModal()}">
        <div class="w-full max-w-xl rounded-2xl p-6 bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="mb-5 flex items-center justify-between border-b border-zinc-100 pb-3">
                <h3 class="text-xl font-bold text-zinc-800">{{ __('Ajouter un Élève') }}</h3>
                <button type="button" onclick="closeCreateStudentModal()" class="rounded-lg p-2 hover:bg-zinc-100 text-zinc-500">×</button>
            </div>

            <form method="POST" action="{{ route('admin.students.store') }}" class="grid gap-4 md:grid-cols-2">
                @csrf

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Nom et Prénom') }} <span class="text-red-500">*</span></label>
                    <input name="name" type="text" required placeholder="ex: Amine Meziane" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Date de Naissance') }} <span class="text-red-500">*</span></label>
                    <input name="date_of_birth" type="date" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Numéro de Téléphone') }}</label>
                    <input name="phone" type="text" placeholder="0555 12 34 56" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Email (Optionnel)') }}</label>
                    <input name="email" type="email" placeholder="eleve@exemple.com" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Acompte / Séances initiales') }}</label>
                    <input name="sessions_left" type="number" min="0" value="0" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Affectation directe à un Groupe') }}</label>
                    <select name="group_id" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sans groupe pour l\'instant') }}</option>
                        @foreach($availableGroups as $grp)
                            <option value="{{ $grp->id }}">
                                {{ $grp->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 mt-2 flex justify-end gap-3">
                    <button type="button" onclick="closeCreateStudentModal()" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-655 hover:bg-zinc-50">{{ __('Annuler') }}</button>
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C]">{{ __('Créer l\'Élève') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="editAccountModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeEditAccountModal()}">
        <div class="w-full max-w-xl rounded-2xl p-6 bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="mb-5 flex items-center justify-between border-b border-zinc-100 pb-3">
                <h3 class="text-xl font-bold text-zinc-800">{{ __('Modifier l\'Étudiant') }}</h3>
                <button type="button" onclick="closeEditAccountModal()" class="rounded-lg p-2 hover:bg-zinc-100 text-zinc-500">×</button>
            </div>

            <form id="editAccountForm" method="POST" action="" class="grid gap-4 md:grid-cols-2">
                @csrf
                @method('PATCH')

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Nom Complet') }} <span class="text-red-500">*</span></label>
                    <input id="edit_account_name" name="name" type="text" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Date de Naissance') }}</label>
                    <input id="edit_account_dob" name="date_of_birth" type="date" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Téléphone') }}</label>
                    <input id="edit_account_phone" name="phone" type="text" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Email (Optionnel)') }}</label>
                    <input id="edit_account_email" name="email" type="email" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Séances Créditées') }}</label>
                    <input id="edit_account_sessions" name="sessions_left" type="number" min="0" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div class="md:col-span-2 mt-2 flex justify-end gap-3">
                    <button type="button" onclick="closeEditAccountModal()" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-655 hover:bg-zinc-50">{{ __('Annuler') }}</button>
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C]">{{ __('Sauvegarder') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateStudentModal() {
            const modal = document.getElementById('createStudentModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCreateStudentModal() {
            const modal = document.getElementById('createStudentModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openEditAccountModal(button) {
            const modal = document.getElementById('editAccountModal');
            const form = document.getElementById('editAccountForm');

            if (!modal || !form || !button) {
                return;
            }

            const id = button.getAttribute('data-id') || '';
            const name = button.getAttribute('data-name') || '';
            const email = button.getAttribute('data-email') || '';
            const phone = button.getAttribute('data-phone') || '';
            const sessions = button.getAttribute('data-sessions-left') || '0';
            const dob = button.getAttribute('data-date-of-birth') || '';

            form.action = @json(route('admin.students.update', ['student' => '__ID__'])).replace('__ID__', id);

            document.getElementById('edit_account_name').value = name;
            document.getElementById('edit_account_email').value = email;
            document.getElementById('edit_account_phone').value = phone;
            document.getElementById('edit_account_sessions').value = sessions;
            document.getElementById('edit_account_dob').value = dob;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditAccountModal() {
            const modal = document.getElementById('editAccountModal');
            if (!modal) {
                return;
            }

            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openEnrollModal(btn) {
            const modal = document.getElementById('enrollStudentModal');
            const nameEl = document.getElementById('enrollStudentName');
            const hiddenInput = document.getElementById('enrollStudentId');
            const enrolledContainer = document.getElementById('enrolledGroupsList');
            const selectEl = document.getElementById('enrollGroupSelect');
            if (!modal || !nameEl || !hiddenInput || !btn) return;

            const studentId = btn.getAttribute('data-id');
            const studentName = btn.getAttribute('data-name');
            const enrolled = JSON.parse(btn.getAttribute('data-enrolled') || '[]');

            nameEl.textContent = studentName;
            hiddenInput.value = studentId;

            // Render existing groups list
            enrolledContainer.innerHTML = '';
            if (enrolled.length > 0) {
                let html = '<p class="text-xs font-bold text-zinc-500 uppercase mb-1 flex items-center gap-1"><svg class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> {{ __("Inscrit actuellement dans :") }}</p><div class="flex flex-wrap gap-1.5">';
                enrolled.forEach(g => {
                    const isStopped = g.status === 'stopped';
                    const badgeCls = isStopped
                        ? 'bg-amber-50 text-amber-900 border-amber-300'
                        : 'bg-blue-50 text-blue-800 border-blue-200';
                    const suffix = isStopped ? ' (' + @json(__('Arrêté')) + ')' : '';
                    html += `<span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold border ${badgeCls}">${g.display_name}${suffix}</span>`;
                });
                html += '</div>';
                enrolledContainer.innerHTML = html;
            } else {
                enrolledContainer.innerHTML = '<div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/50 p-2.5 text-xs text-amber-800 font-medium">⚠️ {{ __("Cet étudiant n\'est inscrit dans aucun groupe pour l\'instant.") }}</div>';
            }

            // Disable only ACTIVE enrolled groups (stopped groups can be selected to reactivate)
            const activeEnrolledIds = enrolled.filter(g => g.status !== 'stopped').map(g => String(g.id));
            Array.from(selectEl.options).forEach(opt => {
                if (!opt.value) return;
                const isAlreadyEnrolled = activeEnrolledIds.includes(String(opt.value));
                opt.disabled = isAlreadyEnrolled;
                const baseText = opt.getAttribute('data-base-text') || opt.textContent.replace(' (Déjà inscrit)', '');
                opt.setAttribute('data-base-text', baseText);
                opt.textContent = isAlreadyEnrolled ? baseText + ' (Déjà inscrit)' : baseText;
            });
            selectEl.value = '';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEnrollModal() {
            const modal = document.getElementById('enrollStudentModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openDeleteStudentModal(btn) {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name') || '';
            const gCount = parseInt(btn.getAttribute('data-groups-count') || '0', 10) || 0;

            document.getElementById('deleteStudentForm').action = @json(route('admin.students.destroy', ['student' => '__ID__'])).replace('__ID__', id);
            document.getElementById('delete-student-name').textContent = name;
            document.getElementById('delete-student-warning').textContent =
                @json(__('Cet élève est inscrit dans :count groupe(s). La suppression effacera sa fiche, ses présences et son historique de paiements.'))
                    .replace(':count', gCount);

            const modal = document.getElementById('deleteStudentModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteStudentModal() {
            const modal = document.getElementById('deleteStudentModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>

    <!-- Tactile Delete Student Modal -->
    <div id="deleteStudentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeDeleteStudentModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <h3 class="text-xl font-black text-zinc-900">{{ __('Supprimer cet élève ?') }}</h3>
            <p id="delete-student-name" class="mt-2 text-base font-extrabold text-zinc-800"></p>
            <p id="delete-student-warning" class="mt-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs font-bold text-red-800"></p>
            <form id="deleteStudentForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeDeleteStudentModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Confirmer la suppression') }}</button>
            </form>
        </div>
    </div>

    <!-- Enroll Student to Group Modal -->
    <div id="enrollStudentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeEnrollModal()}">
        <div class="w-full max-w-md rounded-2xl p-6 bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="mb-4 flex items-center justify-between border-b border-zinc-100 pb-3">
                <div>
                    <h3 class="text-xl font-bold text-zinc-800">{{ __('Affecter à un Groupe') }}</h3>
                    <p class="text-sm text-zinc-500 mt-0.5">{{ __('Élève :') }} <strong id="enrollStudentName" class="text-zinc-800"></strong></p>
                </div>
                <button type="button" onclick="closeEnrollModal()" class="rounded-lg p-2 hover:bg-zinc-100 text-zinc-500">×</button>
            </div>

            <!-- Existing Enrolled Groups Display -->
            <div id="enrolledGroupsList" class="mb-4"></div>

            <form method="POST" action="{{ route('admin.groups.enroll') }}">
                @csrf
                <input type="hidden" name="student_id" id="enrollStudentId" value="">

                <div class="mb-5">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Inscrire dans un autre Groupe') }}</label>
                    <select name="class_id" id="enrollGroupSelect" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sélectionner un groupe') }}</option>
                        @foreach($availableGroups as $grp)
                            <option value="{{ $grp->id }}" data-base-text="{{ $grp->display_name }}">
                                {{ $grp->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeEnrollModal()" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50">{{ __('Annuler') }}</button>
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] cursor-pointer">{{ __('Valider l\'inscription') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
