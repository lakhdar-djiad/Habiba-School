<x-layouts.admin :title="__('Enseignants')" :current-route="'admin.employees.index'">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight md:text-4xl text-zinc-800 leading-tight">
                {{ __('Gestion des Enseignants') }}
            </h1>
            <p class="mt-2 text-base text-zinc-500">
                {{ __('Gérez les profils des enseignants et leur pourcentage de rémunération.') }}
            </p>
        </div>

        <button
            type="button"
            onclick="openCreateTeacherModal()"
            class="inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] transition shadow-md cursor-pointer"
        >
            {{ __('Ajouter un Enseignant') }}
        </button>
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
            <ul class="list-disc space-y-1 pl-5 text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Search filter -->
    <div class="mb-4 rounded-2xl border border-zinc-200 p-4 bg-white">
        <form method="GET" action="{{ route('admin.employees.index') }}" class="flex items-center gap-2">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="{{ __('Rechercher par nom, email ou langue') }}..."
                class="w-full max-w-md rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none bg-zinc-50 focus:bg-white focus:ring-2 focus:ring-[#006A41]"
            >
            <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] transition">
                {{ __('Filtrer') }}
            </button>
            @if($search)
                <a href="{{ route('admin.employees.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50">
                    {{ __('Réinitialiser') }}
                </a>
            @endif
        </form>
    </div>

    <!-- Teachers List -->
    <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm">
        @if($teachers->isEmpty())
            <div class="p-12 text-center text-zinc-400">
                <p class="text-lg font-semibold text-zinc-650">{{ __('Aucun enseignant trouvé') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 text-zinc-500">
                        <tr class="border-b border-zinc-200">
                            <th class="px-6 py-4 text-left font-semibold">{{ __('Enseignant') }}</th>
                            <th class="px-6 py-4 text-left font-semibold">{{ __('Email & Tél') }}</th>
                            <th class="px-6 py-4 text-center font-semibold">{{ __('Commission (%)') }}</th>
                            <th class="px-6 py-4 text-left font-semibold">{{ __('Langue préférée') }}</th>
                            <th class="px-6 py-4 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($teachers as $teacher)
                            <tr class="border-b border-zinc-100 hover:bg-zinc-50/50">
                                <td class="px-6 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold bg-green-50 text-green-700 border border-green-100">
                                            {{ strtoupper(substr($teacher->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-zinc-800 leading-tight">{{ $teacher->name }}</p>
                                            <p class="text-xs text-zinc-400 mt-0.5">{{ $teacher->bio ?: '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-zinc-600">
                                    <p class="font-medium text-zinc-800">{{ $teacher->email }}</p>
                                    <p class="text-xs text-zinc-450">{{ $teacher->phone ?: '-' }}</p>
                                </td>
                                <td class="px-6 py-5 text-center font-bold text-emerald-700">
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs border border-emerald-200">
                                        {{ $teacher->commission_percentage ?? 50 }}%
                                    </span>
                                </td>
                                <td class="px-6 py-5">
                                    @if($teacher->preferred_language)
                                        <span class="rounded bg-zinc-100 text-zinc-800 px-2 py-0.5 text-xs font-semibold uppercase">
                                            {{ $teacher->preferred_language }}
                                        </span>
                                    @else
                                        <span class="text-xs text-zinc-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex justify-end items-center gap-2">
                                        <a
                                            href="{{ route('admin.teachers.show', $teacher) }}"
                                            class="inline-flex items-center gap-1 text-xs font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 px-2.5 py-1.5 rounded-lg border border-zinc-200"
                                            title="{{ __('Historique / Fiche') }}"
                                        >
                                            <span>📋 {{ __('Fiche') }}</span>
                                        </a>

                                        <button
                                            type="button"
                                            onclick="openEditTeacherModal(this)"
                                            data-id="{{ $teacher->id }}"
                                            data-name="{{ $teacher->name }}"
                                            data-email="{{ $teacher->email }}"
                                            data-phone="{{ $teacher->phone }}"
                                            data-commission-percentage="{{ $teacher->commission_percentage ?? 50 }}"
                                            data-preferred-language="{{ $teacher->preferred_language }}"
                                            data-bio="{{ $teacher->bio }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition hover:bg-zinc-100 text-zinc-500"
                                            title="{{ __('Modifier') }}"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>

                                        <form method="POST" action="{{ route('admin.employees.teachers.destroy', $teacher) }}" onsubmit="return confirm('{{ __('Supprimer ce compte enseignant ?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition hover:bg-red-50 text-red-650" title="{{ __('Supprimer') }}">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12M9 7V4h6v3m-7 4v6m4-6v6m5 4H7a2 2 0 01-2-2V7h14v12a2 2 0 01-2 2z"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <!-- Create Teacher Modal -->
    <div id="createTeacherModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeCreateTeacherModal()}">
        <div class="w-full max-w-xl rounded-2xl p-6 bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="mb-4 flex items-center justify-between border-b border-zinc-100 pb-3">
                <h3 class="text-xl font-bold text-zinc-800">{{ __('Nouveau Professeur') }}</h3>
                <button type="button" onclick="closeCreateTeacherModal()" class="rounded-lg p-2 hover:bg-zinc-100 text-zinc-500">×</button>
            </div>
            <form method="POST" action="{{ route('admin.employees.teachers.store') }}" class="grid gap-4 md:grid-cols-2">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Nom Complet') }}</label>
                    <input name="name" type="text" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Adresse Email') }}</label>
                    <input name="email" type="email" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Numéro de Téléphone') }}</label>
                    <input name="phone" type="text" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Pourcentage Commission (%)') }}</label>
                    <input name="commission_percentage" type="number" min="0" max="100" value="50" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Langue Préférée') }}</label>
                    <select name="preferred_language" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sélectionner la langue') }}</option>
                        @foreach($languageOptions as $lang)
                            <option value="{{ $lang }}">{{ strtoupper($lang) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Biographie / Notes') }}</label>
                    <textarea name="bio" rows="3" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none resize-none"></textarea>
                </div>
                <div class="md:col-span-2 mt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeCreateTeacherModal()" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50">{{ __('Annuler') }}</button>
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C]">{{ __('Créer') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Teacher Modal -->
    <div id="editTeacherModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeEditTeacherModal()}">
        <div class="w-full max-w-xl rounded-2xl p-6 bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="mb-4 flex items-center justify-between border-b border-zinc-100 pb-3">
                <h3 class="text-xl font-bold text-zinc-800">{{ __('Modifier l\'Enseignant') }}</h3>
                <button type="button" onclick="closeEditTeacherModal()" class="rounded-lg p-2 hover:bg-zinc-100 text-zinc-500">×</button>
            </div>
            <form id="editTeacherForm" method="POST" action="" class="grid gap-4 md:grid-cols-2">
                @csrf
                @method('PATCH')
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Nom Complet') }}</label>
                    <input id="edit_teacher_name" name="name" type="text" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Adresse Email') }}</label>
                    <input id="edit_teacher_email" name="email" type="email" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Numéro de Téléphone') }}</label>
                    <input id="edit_teacher_phone" name="phone" type="text" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Pourcentage Commission (%)') }}</label>
                    <input id="edit_teacher_commission" name="commission_percentage" type="number" min="0" max="100" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Langue Préférée') }}</label>
                    <select id="edit_teacher_language" name="preferred_language" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sélectionner la langue') }}</option>
                        @foreach($languageOptions as $lang)
                            <option value="{{ $lang }}">{{ strtoupper($lang) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Biographie / Notes') }}</label>
                    <textarea id="edit_teacher_bio" name="bio" rows="3" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none resize-none"></textarea>
                </div>
                <div class="md:col-span-2 mt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeEditTeacherModal()" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50">{{ __('Annuler') }}</button>
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C]">{{ __('Sauvegarder') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateTeacherModal() {
            const modal = document.getElementById('createTeacherModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCreateTeacherModal() {
            const modal = document.getElementById('createTeacherModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openEditTeacherModal(button) {
            const modal = document.getElementById('editTeacherModal');
            const form = document.getElementById('editTeacherForm');
            if (!modal || !form || !button) return;

            const id = button.getAttribute('data-id') || '';
            form.action = @json(route('admin.employees.teachers.update', ['teacher' => '__ID__'])).replace('__ID__', id);

            document.getElementById('edit_teacher_name').value = button.getAttribute('data-name') || '';
            document.getElementById('edit_teacher_email').value = button.getAttribute('data-email') || '';
            document.getElementById('edit_teacher_phone').value = button.getAttribute('data-phone') || '';
            const rawComm = button.getAttribute('data-commission-percentage');
            document.getElementById('edit_teacher_commission').value = (rawComm !== null && rawComm !== '') ? rawComm : '50';
            document.getElementById('edit_teacher_language').value = button.getAttribute('data-preferred-language') || '';
            document.getElementById('edit_teacher_bio').value = button.getAttribute('data-bio') || '';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditTeacherModal() {
            const modal = document.getElementById('editTeacherModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-layouts.admin>
