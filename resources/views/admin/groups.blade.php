<x-layouts.admin :title="__('Groupes')" :current-route="'admin.groups'">
    <div class="mb-6">
        <h1 class="text-3xl font-extrabold tracking-tight md:text-4xl text-zinc-800 leading-tight">
            {{ __('Gestion des Groupes') }}
        </h1>
        <p class="mt-2 text-base text-zinc-500">
            {{ __('Créez des groupes, inscrivez des étudiants et planifiez les enseignants.') }}
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold bg-green-50 border-green-200 text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold bg-red-50 border-red-200 text-red-755">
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

    <!-- Create and Enroll Forms -->
    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <!-- Create Group Form -->
        <section class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <h2 class="text-lg font-bold text-zinc-800">{{ __('Créer un Groupe') }}</h2>
            <p class="mt-1 text-sm text-zinc-400">{{ __('Sélectionnez un cours, un enseignant et la capacité maximale.') }}</p>

            <form method="POST" action="{{ route('admin.groups.store') }}" class="mt-4 grid gap-3 md:grid-cols-2">
                @csrf

                <div>
                    <label for="create_group_course_id" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Cours') }}</label>
                    <select id="create_group_course_id" name="course_id" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sélectionner un cours') }}</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id') === (string) $course->id)>
                                {{ $course->name }} ({{ $course->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="create_group_teacher_id" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Enseignant') }}</label>
                    <select id="create_group_teacher_id" name="teacher_id" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Non assigné') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="create_group_capacity" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Capacité') }}</label>
                    <input
                        id="create_group_capacity"
                        type="number"
                        name="capacity"
                        min="1"
                        max="200"
                        value="{{ old('capacity', 30) }}"
                        required
                        class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none"
                    >
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] transition cursor-pointer">
                        {{ __('Créer le Groupe') }}
                    </button>
                </div>
            </form>
        </section>

        <!-- Ajouter un Créneau Horaire -->
        <section class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <h2 class="text-lg font-bold text-zinc-800">{{ __('Ajouter un Créneau Horaire') }}</h2>
            <p class="mt-1 text-sm text-zinc-400">{{ __('Affectez un jour et un horaire à un groupe existant.') }}</p>

            <form method="POST" action="{{ route('admin.schedule.store') }}" class="mt-4 grid gap-3 md:grid-cols-2">
                @csrf

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Groupe') }}</label>
                    <select name="class_id" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sélectionner un groupe') }}</option>
                        @foreach(($allGroupsForSchedule ?? $groups) as $g)
                            <option value="{{ $g->id }}">
                                {{ $g->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Jour (Optionnel)') }}</label>
                    <select name="day_of_week" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Aucun / Optionnel') }}</option>
                        @foreach(['saturday' => __('Samedi'), 'sunday' => __('Dimanche'), 'monday' => __('Lundi'), 'tuesday' => __('Mardi'), 'wednesday' => __('Mercredi'), 'thursday' => __('Jeudi'), 'friday' => __('Vendredi')] as $dayKey => $dayLabel)
                            <option value="{{ $dayKey }}">{{ $dayLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Heure de Début (Optionnel)') }}</label>
                    <input name="start_time" type="time" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Heure de Fin (Optionnel)') }}</label>
                    <input name="end_time" type="time" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Salle (Optionnel)') }}</label>
                    <select name="room_id" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sans salle') }}</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}">{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] transition cursor-pointer">
                        {{ __('Ajouter le Créneau') }}
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- Filters -->
    <div class="mb-4 rounded-2xl border border-zinc-200 p-4 bg-white">
        <form method="GET" action="{{ route('admin.groups') }}" class="grid gap-3 md:grid-cols-4">
            <div>
                <label for="search" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Rechercher un Cours') }}</label>
                <input
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    type="text"
                    placeholder="{{ __('Nom du cours') }}"
                    class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none bg-zinc-50 focus:bg-white"
                >
            </div>

            <div>
                <label for="teacher_id" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Enseignant') }}</label>
                <select
                    id="teacher_id"
                    name="teacher_id"
                    class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none bg-zinc-50 focus:bg-white"
                >
                    <option value="">{{ __('Tous') }}</option>
                    <option value="unassigned" @selected($teacherId === 'unassigned')>{{ __('Non assigné') }}</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected($teacherId !== '' && (int) $teacherId === $teacher->id)>{{ $teacher->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="day" class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Jour') }}</label>
                <select
                    id="day"
                    name="day"
                    class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none bg-zinc-50 focus:bg-white"
                >
                    <option value="">{{ __('Tous') }}</option>
                    @foreach(['samedi' => 'Samedi', 'dimanche' => 'Dimanche', 'lundi' => 'Lundi', 'mardi' => 'Mardi', 'mercredi' => 'Mercredi', 'jeudi' => 'Jeudi', 'vendredi' => 'Vendredi'] as $weekdayKey => $weekdayLabel)
                        <option value="{{ $weekdayKey }}" @selected($day === $weekdayKey)>{{ $weekdayLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C]"
                >
                    {{ __('Filtrer') }}
                </button>
                <a
                    href="{{ route('admin.groups') }}"
                    class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50"
                >
                    {{ __('Réinitialiser') }}
                </a>
            </div>
        </form>
    </div>

    <!-- Groups Grid -->
    @if($groups->isEmpty())
        <section class="rounded-3xl border border-zinc-200 p-12 text-center bg-white shadow-xs">
            <p class="text-lg font-semibold text-zinc-700">{{ __('Aucun groupe trouvé') }}</p>
        </section>
    @else
        <div class="grid gap-6 xl:grid-cols-2">
            @foreach($groups as $group)
                <article class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-zinc-800">
                                {{ $group->display_name }}
                            </h2>
                            <p class="text-xs text-zinc-400">
                                {{ $group->course?->code ?? 'N/A' }} • {{ \App\Models\CourseClass::formatStudentCount((int) $group->active_students_count) }} / {{ $group->capacity }}
                                @if((int) ($group->stopped_students_count ?? 0) > 0)
                                    • <span class="font-semibold text-amber-700">{{ $group->stopped_students_count }} {{ __('arrêté(s)') }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-100">
                                {{ \App\Models\CourseClass::formatStudentCount((int) $group->active_students_count) }} / {{ $group->capacity }}
                            </span>
                            @if((int) ($group->stopped_students_count ?? 0) > 0)
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    {{ __('Arrêté') }}: {{ $group->stopped_students_count }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @php
                        $activeGroupStudents = $group->students
                            ->filter(fn ($s) => ($s->pivot?->status ?? \App\Models\CourseClass::ENROLLMENT_ACTIVE) !== \App\Models\CourseClass::ENROLLMENT_STOPPED)
                            ->values();
                        $stoppedGroupStudents = $group->students
                            ->filter(fn ($s) => ($s->pivot?->status ?? \App\Models\CourseClass::ENROLLMENT_ACTIVE) === \App\Models\CourseClass::ENROLLMENT_STOPPED)
                            ->values();
                        $sortedGroupStudents = $activeGroupStudents
                            ->concat($stoppedGroupStudents)
                            ->values()
                            ->map(fn ($s, $idx) => [
                                'number' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                                'id' => $s->id,
                                'name' => $s->name,
                                'email' => $s->email,
                                'phone' => $s->phone,
                                'status' => ($s->pivot?->status === \App\Models\CourseClass::ENROLLMENT_STOPPED) ? 'stopped' : 'active',
                                'stopped_at' => $s->pivot?->stopped_at ? \Carbon\Carbon::parse($s->pivot->stopped_at)->format('d/m/Y') : null,
                            ])
                            ->values();
                    @endphp

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button
                            type="button"
                            onclick="openStudentsListModal(this)"
                            data-group-id="{{ $group->id }}"
                            data-group-title="{{ $group->display_name }}"
                            data-students='@json($sortedGroupStudents)'
                            class="rounded-lg border border-blue-200 bg-blue-50/50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50 cursor-pointer"
                        >
                            {{ __('Liste des Étudiants') }} ({{ $sortedGroupStudents->count() }})
                        </button>

                        @php
                            $groupSchedulesJson = $group->schedules->map(fn ($slot) => [
                                'id' => $slot->id,
                                'day_of_week' => $slot->day_of_week ?? '',
                                'start_time' => $slot->start_time ? ($slot->start_time instanceof \Carbon\CarbonInterface ? $slot->start_time->format('H:i') : substr((string) $slot->start_time, 0, 5)) : '',
                                'end_time' => $slot->end_time ? ($slot->end_time instanceof \Carbon\CarbonInterface ? $slot->end_time->format('H:i') : substr((string) $slot->end_time, 0, 5)) : '',
                                'room_id' => $slot->room_id ? (string) $slot->room_id : '',
                            ])->values();
                        @endphp

                        <button
                            type="button"
                            onclick="openEditGroupModal(this)"
                            data-id="{{ $group->id }}"
                            data-course-id="{{ $group->course_id }}"
                            data-teacher-id="{{ $group->teacher_id }}"
                            data-capacity="{{ $group->capacity }}"
                            data-schedules='@json($groupSchedulesJson)'
                            class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-semibold text-zinc-600 hover:bg-zinc-50 cursor-pointer"
                        >
                            {{ __('Modifier') }}
                        </button>

                        <button
                            type="button"
                            onclick="openDeleteGroupModal(this)"
                            data-id="{{ $group->id }}"
                            data-name="{{ $group->display_name }}"
                            data-students-count="{{ $group->active_students_count + ($group->stopped_students_count ?? 0) }}"
                            data-schedules-count="{{ $group->schedules->count() }}"
                            class="rounded-lg border border-red-200 bg-red-50/70 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 cursor-pointer"
                        >
                            {{ __('Supprimer') }}
                        </button>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-zinc-200 p-3 bg-zinc-50/30">
                            <p class="text-xs font-semibold text-zinc-400 uppercase">{{ __('Enseignant') }}</p>
                            <p class="mt-1 text-sm font-semibold text-zinc-800">{{ $group->teacher?->name ?? __('Non assigné') }}</p>
                        </div>

                        <div class="rounded-xl border border-zinc-200 p-3 bg-zinc-50/30">
                            <p class="text-xs font-semibold text-zinc-400 uppercase">{{ __('Planning Hebdomadaire') }}</p>
                            <div class="mt-1 flex flex-wrap gap-1">
                                @forelse($group->schedules as $slot)
                                    @php
                                        $slotDay = $slot->day_of_week
                                            ? (['monday'=>__('Lun'),'tuesday'=>__('Mar'),'wednesday'=>__('Mer'),'thursday'=>__('Jeu'),'friday'=>__('Ven'),'saturday'=>__('Sam'),'sunday'=>__('Dim')][strtolower((string) $slot->day_of_week)] ?? ucfirst(substr((string) $slot->day_of_week, 0, 3)))
                                            : '';
                                        $slotStart = $slot->start_time ? \Carbon\Carbon::parse($slot->start_time)->format('H:i') : '';
                                        $slotEnd = $slot->end_time ? \Carbon\Carbon::parse($slot->end_time)->format('H:i') : '';
                                        $slotTime = $slotStart !== '' && $slotEnd !== '' ? "{$slotStart}-{$slotEnd}" : ($slotStart ?: $slotEnd);
                                        $slotRoom = $slot->room ? '('.$slot->room->name.')' : '';
                                        $slotText = trim(implode(' ', array_filter([$slotDay, $slotTime, $slotRoom])));
                                    @endphp
                                    @if($slotText !== '')
                                        <span class="rounded px-2 py-0.5 text-xs bg-zinc-200 text-zinc-800 font-medium">
                                            {{ $slotText }}
                                        </span>
                                    @endif
                                @empty
                                    <span class="text-xs text-zinc-400">{{ __('Aucun créneau') }}</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $groups->links() }}
        </div>
    @endif

    <!-- Students List Modal -->
    <div id="studentsListModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeStudentsListModal()}">
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col rounded-2xl bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="border-b border-zinc-100 p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 id="studentsListTitle" class="text-xl font-bold text-zinc-800">{{ __('Liste des Étudiants') }}</h3>
                    </div>
                    <button type="button" onclick="closeStudentsListModal()" class="rounded-lg p-2 hover:bg-zinc-100">
                        <svg class="h-5 w-5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-5">
                <div id="studentsListEmpty" class="hidden text-center text-sm text-zinc-400 py-6">
                    {{ __('Aucun étudiant inscrit dans ce groupe.') }}
                </div>
                <div id="studentsListRows" class="flex flex-col gap-3"></div>
            </div>
        </div>
    </div>

    <!-- Edit Group Modal (with multi-slot schedule management) -->
    <div id="editGroupModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeEditGroupModal()}">
        <div class="w-full max-w-2xl rounded-2xl p-6 bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="mb-5 flex items-center justify-between border-b border-zinc-100 pb-3">
                <h3 class="text-xl font-bold text-zinc-800">{{ __('Modifier le Groupe') }}</h3>
                <button type="button" onclick="closeEditGroupModal()" class="inline-flex h-10 w-10 items-center justify-center rounded-xl hover:bg-zinc-100 cursor-pointer">
                    <svg class="h-5 w-5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="editGroupForm" method="POST" action="" class="space-y-5">
                @csrf
                @method('PATCH')
                <input type="hidden" name="schedules_submitted" value="1">

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Cours') }}</label>
                        <select id="edit_group_course_id" name="course_id" required class="w-full min-h-[44px] rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->name }} ({{ $course->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Enseignant') }}</label>
                        <select id="edit_group_teacher_id" name="teacher_id" class="w-full min-h-[44px] rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                            <option value="">{{ __('Non assigné') }}</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Capacité') }}</label>
                        <input id="edit_group_capacity" type="number" name="capacity" min="1" max="200" required class="w-full min-h-[44px] rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                    </div>
                </div>

                <!-- Gestion complète des créneaux horaires (0, 1 ou plusieurs — tous optionnels) -->
                <div class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-extrabold text-zinc-800">🗓️ {{ __('Créneaux horaires (Optionnel)') }}</h4>
                            <p class="text-xs text-zinc-500">{{ __('Ajoutez, modifiez ou supprimez librement 0, 1 ou plusieurs créneaux hebdomadaires sans blocage de conflit.') }}</p>
                        </div>
                        <button
                            type="button"
                            onclick="addEditGroupScheduleRow()"
                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border-2 border-emerald-300 bg-emerald-50 px-3.5 text-xs font-extrabold text-[#006A41] hover:bg-emerald-100 cursor-pointer"
                        >
                            <span>+ {{ __('Ajouter un créneau') }}</span>
                        </button>
                    </div>

                    <div id="edit-group-schedules-empty" class="hidden rounded-lg border border-dashed border-zinc-300 bg-white px-3 py-3 text-center text-xs font-semibold text-zinc-400">
                        {{ __('Aucun créneau fixe (4 séances/mois par défaut dans le tableau des présences).') }}
                    </div>

                    <div id="edit-group-schedules-list" class="space-y-2.5"></div>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-zinc-100">
                    <button type="button" onclick="closeEditGroupModal()" class="min-h-[46px] rounded-xl border-2 border-zinc-200 px-4 text-sm font-bold text-zinc-600 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                    <button type="submit" class="min-h-[46px] rounded-xl px-5 text-sm font-extrabold text-white bg-[#006A41] hover:bg-[#034C3C] cursor-pointer">{{ __('Sauvegarder') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Schedule Popup Modal (after group creation) -->
    <div id="schedulePopupModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeSchedulePopup()}">
        <div class="w-full max-w-lg rounded-2xl p-6 bg-white shadow-xl" onclick="event.stopPropagation()">
            <div class="mb-5 flex items-center justify-between border-b border-zinc-100 pb-3">
                <div>
                    <h3 class="text-xl font-bold text-zinc-800">🗓️ {{ __('Ajouter un Créneau') }}</h3>
                    <p class="text-sm text-zinc-400 mt-1" id="schedulePopupSubtitle">{{ __('Étape optionnelle : planifiez un horaire pour le nouveau groupe.') }}</p>
                </div>
                <button type="button" onclick="closeSchedulePopup()" class="rounded-lg p-2 hover:bg-zinc-100 text-zinc-500">×</button>
            </div>

            <form method="POST" action="{{ route('admin.schedule.store') }}" class="grid gap-4 md:grid-cols-2">
                @csrf
                <input type="hidden" name="class_id" id="schedulePopupClassId" value="">

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Jour (Optionnel)') }}</label>
                    <select name="day_of_week" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Aucun / Optionnel') }}</option>
                        @foreach(['saturday' => __('Samedi'), 'sunday' => __('Dimanche'), 'monday' => __('Lundi'), 'tuesday' => __('Mardi'), 'wednesday' => __('Mercredi'), 'thursday' => __('Jeudi'), 'friday' => __('Vendredi')] as $dayKey => $dayLabel)
                            <option value="{{ $dayKey }}">{{ $dayLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Salle (Optionnel)') }}</label>
                    <select name="room_id" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Sans salle') }}</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}">{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Heure de Début (Optionnel)') }}</label>
                    <input name="start_time" type="time" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-500 uppercase">{{ __('Heure de Fin (Optionnel)') }}</label>
                    <input name="end_time" type="time" class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm bg-zinc-50 focus:bg-white outline-none">
                </div>

                <div class="md:col-span-2 mt-2 flex justify-end gap-3">
                    <button type="button" onclick="closeSchedulePopup()" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-semibold text-zinc-600 hover:bg-zinc-50">{{ __('Passer cette étape') }}</button>
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C]">{{ __('Ajouter le Créneau') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Auto-open schedule popup after group creation
        @if(session('new_group_id'))
            document.addEventListener('DOMContentLoaded', function() {
                const modal = document.getElementById('schedulePopupModal');
                const classInput = document.getElementById('schedulePopupClassId');
                const subtitle = document.getElementById('schedulePopupSubtitle');
                if (modal && classInput) {
                    classInput.value = '{{ session("new_group_id") }}';
                    subtitle.textContent = 'Groupe {{ session("new_group_label") }} créé avec succès ! Ajoutez-lui un créneau horaire.';
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }
            });
        @endif

        function closeSchedulePopup() {
            const modal = document.getElementById('schedulePopupModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        const GROUP_STATUS_ROUTE = @json(route('admin.groups.students.status', ['group' => '__GROUP__', 'student' => '__STUDENT__']));
        const GROUP_I18N = {
            stoppedBadge: @json(__('Arrêté')),
            stoppedSince: @json(__('Arrêté le')),
            stopBtn: @json(__('Arrêter')),
            reactivateBtn: @json(__('Réactiver')),
            removeBtn: @json(__('Retirer')),
            confirmStopTitle: @json(__('Marquer cet élève comme arrêté ?')),
            confirmStopDesc: @json(__('L\'élève sera masqué de l\'appel quotidien de ce groupe mais son historique de présences et ses paiements seront conservés intégralement. Cette action est réversible à tout moment.')),
            confirmReactivateTitle: @json(__('Réactiver cet élève dans ce groupe ?')),
            confirmReactivateDesc: @json(__('L\'élève réapparaîtra dans la liste active de l\'appel quotidien pour ce groupe.')),
            confirmRemoveTitle: @json(__('Retirer cet élève du groupe ?')),
            confirmRemoveDesc: @json(__('L\'inscription de cet élève à ce groupe sera supprimée. Pour conserver son historique dans le tableau mensuel, préférez le bouton Arrêter.')),
        };

        function escHtml(v) {
            return String(v ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function openStudentsListModal(btn) {
            const id = btn.getAttribute('data-group-id');
            const title = btn.getAttribute('data-group-title');
            const students = JSON.parse(btn.getAttribute('data-students') || '[]');

            document.getElementById('studentsListTitle').innerText = title;
            const rows = document.getElementById('studentsListRows');
            rows.innerHTML = '';

            if (students.length === 0) {
                document.getElementById('studentsListEmpty').classList.remove('hidden');
            } else {
                document.getElementById('studentsListEmpty').classList.add('hidden');
                students.forEach(s => {
                    const isStopped = s.status === 'stopped';
                    const row = document.createElement('div');
                    row.className = `flex flex-wrap items-center justify-between gap-3 border rounded-xl p-3 ${isStopped ? 'border-amber-200 bg-amber-50/40' : 'border-zinc-200 bg-zinc-50/50'}`;

                    const stoppedBadge = isStopped
                        ? `<span class="inline-flex items-center rounded-md bg-amber-100 border border-amber-300 px-2 py-0.5 text-xs font-extrabold text-amber-900">${escHtml(GROUP_I18N.stoppedBadge)}${s.stopped_at ? ' • ' + escHtml(s.stopped_at) : ''}</span>`
                        : '';

                    const toggleStatusBtn = isStopped
                        ? `<button type="button" class="min-h-[44px] rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 text-xs font-extrabold text-emerald-800 hover:bg-emerald-100 cursor-pointer" data-action="reactivate">${escHtml(GROUP_I18N.reactivateBtn)}</button>`
                        : `<button type="button" class="min-h-[44px] rounded-xl border border-amber-300 bg-amber-50 px-3.5 text-xs font-extrabold text-amber-900 hover:bg-amber-100 cursor-pointer" data-action="stop">${escHtml(GROUP_I18N.stopBtn)}</button>`;

                    row.innerHTML = `
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-zinc-200/80 text-xs font-black text-zinc-700">${escHtml(s.number || '')}</span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold ${isStopped ? 'text-zinc-600' : 'text-zinc-900'}">${escHtml(s.name)}</p>
                                    ${stoppedBadge}
                                </div>
                                <p class="text-xs text-zinc-500 mt-0.5">${escHtml(s.phone || '-')}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            ${toggleStatusBtn}
                            <button type="button" class="min-h-[44px] rounded-xl border border-red-200 bg-white px-3 text-xs font-bold text-red-700 hover:bg-red-50 cursor-pointer" data-action="remove">
                                ${escHtml(GROUP_I18N.removeBtn)}
                            </button>
                        </div>
                    `;

                    row.querySelector('[data-action="stop"], [data-action="reactivate"]')?.addEventListener('click', () => {
                        openGroupEnrollmentStatusModal(id, title, s.id, s.name, isStopped ? 'active' : 'stopped');
                    });
                    row.querySelector('[data-action="remove"]')?.addEventListener('click', () => {
                        openRemoveStudentModal(id, title, s.id, s.name);
                    });

                    rows.appendChild(row);
                });
            }

            const modal = document.getElementById('studentsListModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openGroupEnrollmentStatusModal(groupId, groupTitle, studentId, studentName, targetStatus) {
            const isStopping = targetStatus === 'stopped';
            const form = document.getElementById('groupEnrollmentStatusForm');
            form.action = GROUP_STATUS_ROUTE
                .replace('__GROUP__', String(groupId))
                .replace('__STUDENT__', String(studentId));
            document.getElementById('groupEnrollmentStatusValue').value = targetStatus;
            document.getElementById('groupEnrollmentStatusTitle').textContent = isStopping
                ? GROUP_I18N.confirmStopTitle
                : GROUP_I18N.confirmReactivateTitle;
            document.getElementById('groupEnrollmentStatusTarget').textContent = `${studentName} — ${groupTitle}`;
            document.getElementById('groupEnrollmentStatusDesc').textContent = isStopping
                ? GROUP_I18N.confirmStopDesc
                : GROUP_I18N.confirmReactivateDesc;

            const confirmBtn = document.getElementById('groupEnrollmentStatusConfirmBtn');
            confirmBtn.textContent = isStopping ? GROUP_I18N.stopBtn : GROUP_I18N.reactivateBtn;
            confirmBtn.className = isStopping
                ? 'min-h-[48px] rounded-xl bg-amber-600 px-5 text-sm font-extrabold text-white hover:bg-amber-700 cursor-pointer'
                : 'min-h-[48px] rounded-xl bg-[#006A41] px-5 text-sm font-extrabold text-white hover:bg-[#034C3C] cursor-pointer';

            const modal = document.getElementById('groupEnrollmentStatusModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeGroupEnrollmentStatusModal() {
            const modal = document.getElementById('groupEnrollmentStatusModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openRemoveStudentModal(groupId, groupTitle, studentId, studentName) {
            document.getElementById('removeStudentClassId').value = String(groupId);
            document.getElementById('removeStudentStudentId').value = String(studentId);
            document.getElementById('removeStudentTarget').textContent = `${studentName} — ${groupTitle}`;

            const modal = document.getElementById('removeStudentConfirmModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeRemoveStudentModal() {
            const modal = document.getElementById('removeStudentConfirmModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function closeStudentsListModal() {
            const modal = document.getElementById('studentsListModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        const EDIT_SCHEDULE_ROOMS = @json($rooms->map(fn ($r) => ['id' => (string) $r->id, 'name' => $r->name])->values());
        const EDIT_SCHEDULE_DAYS = [
            { value: '', label: @json(__('Jour (optionnel)')) },
            { value: 'saturday', label: @json(__('Samedi')) },
            { value: 'sunday', label: @json(__('Dimanche')) },
            { value: 'monday', label: @json(__('Lundi')) },
            { value: 'tuesday', label: @json(__('Mardi')) },
            { value: 'wednesday', label: @json(__('Mercredi')) },
            { value: 'thursday', label: @json(__('Jeudi')) },
            { value: 'friday', label: @json(__('Vendredi')) },
        ];
        let editScheduleRowIdx = 0;

        function syncEditGroupSchedulesEmptyState() {
            const list = document.getElementById('edit-group-schedules-list');
            const empty = document.getElementById('edit-group-schedules-empty');
            if (!list || !empty) return;
            empty.classList.toggle('hidden', list.children.length > 0);
        }

        function addEditGroupScheduleRow(slot = null) {
            const list = document.getElementById('edit-group-schedules-list');
            if (!list) return;

            const idx = editScheduleRowIdx++;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 sm:grid-cols-12 gap-2 items-center rounded-xl border border-zinc-200 bg-white p-2.5';

            const dayOptions = EDIT_SCHEDULE_DAYS.map(d =>
                `<option value="${escHtml(d.value)}" ${(slot?.day_of_week || '') === d.value ? 'selected' : ''}>${escHtml(d.label)}</option>`
            ).join('');

            const roomOptions = `<option value="">${escHtml(@json(__('Sans salle')))}</option>` + EDIT_SCHEDULE_ROOMS.map(r =>
                `<option value="${escHtml(r.id)}" ${String(slot?.room_id || '') === r.id ? 'selected' : ''}>${escHtml(r.name)}</option>`
            ).join('');

            row.innerHTML = `
                <input type="hidden" name="schedules[${idx}][id]" value="${escHtml(slot?.id || '')}">
                <div class="sm:col-span-3">
                    <select name="schedules[${idx}][day_of_week]" class="w-full min-h-[44px] rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 text-sm font-semibold text-zinc-800 focus:bg-white outline-none">
                        ${dayOptions}
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <input type="time" name="schedules[${idx}][start_time]" value="${escHtml(slot?.start_time || '')}" class="w-full min-h-[44px] rounded-lg border border-zinc-200 bg-zinc-50 px-2 text-sm font-semibold text-zinc-800 focus:bg-white outline-none" title="${escHtml(@json(__('Début')))}">
                </div>
                <div class="sm:col-span-2">
                    <input type="time" name="schedules[${idx}][end_time]" value="${escHtml(slot?.end_time || '')}" class="w-full min-h-[44px] rounded-lg border border-zinc-200 bg-zinc-50 px-2 text-sm font-semibold text-zinc-800 focus:bg-white outline-none" title="${escHtml(@json(__('Fin')))}">
                </div>
                <div class="sm:col-span-3">
                    <select name="schedules[${idx}][room_id]" class="w-full min-h-[44px] rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 text-sm font-semibold text-zinc-800 focus:bg-white outline-none">
                        ${roomOptions}
                    </select>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="button" class="inline-flex min-h-[44px] w-full sm:w-auto items-center justify-center rounded-lg border border-red-200 bg-red-50 px-3 text-xs font-extrabold text-red-700 hover:bg-red-100 cursor-pointer" data-remove-slot title="${escHtml(@json(__('Supprimer ce créneau')))}">
                        🗑 {{ __('Supprimer') }}
                    </button>
                </div>
            `;

            row.querySelector('[data-remove-slot]')?.addEventListener('click', () => {
                row.remove();
                syncEditGroupSchedulesEmptyState();
            });

            list.appendChild(row);
            syncEditGroupSchedulesEmptyState();
        }

        function openEditGroupModal(btn) {
            const id = btn.getAttribute('data-id');
            const courseId = btn.getAttribute('data-course-id');
            const teacherId = btn.getAttribute('data-teacher-id') || '';
            const capacity = btn.getAttribute('data-capacity');
            const schedules = JSON.parse(btn.getAttribute('data-schedules') || '[]');

            const form = document.getElementById('editGroupForm');
            form.action = @json(route('admin.groups.update', ['group' => '__ID__'])).replace('__ID__', id);

            document.getElementById('edit_group_course_id').value = courseId;
            document.getElementById('edit_group_teacher_id').value = teacherId;
            document.getElementById('edit_group_capacity').value = capacity;

            const list = document.getElementById('edit-group-schedules-list');
            if (list) list.innerHTML = '';
            editScheduleRowIdx = 0;

            schedules.forEach(slot => addEditGroupScheduleRow(slot));
            syncEditGroupSchedulesEmptyState();

            const modal = document.getElementById('editGroupModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditGroupModal() {
            const modal = document.getElementById('editGroupModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openDeleteGroupModal(btn) {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name') || '';
            const stCount = parseInt(btn.getAttribute('data-students-count') || '0', 10) || 0;
            const schCount = parseInt(btn.getAttribute('data-schedules-count') || '0', 10) || 0;

            document.getElementById('deleteGroupForm').action = @json(route('admin.groups.destroy', ['group' => '__ID__'])).replace('__ID__', id);
            document.getElementById('delete-group-name').textContent = name;
            document.getElementById('delete-group-warning').textContent =
                @json(__('Ce groupe contient :students élève(s) inscrit(s) et :schedules créneau(x) horaire(s). La suppression retirera les inscriptions et l\'historique de présence liés à ce groupe.'))
                    .replace(':students', stCount)
                    .replace(':schedules', schCount);

            const modal = document.getElementById('deleteGroupModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteGroupModal() {
            const modal = document.getElementById('deleteGroupModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>

    <!-- Tactile Stop / Reactivate Enrollment Confirmation Modal (no note field) -->
    <div id="groupEnrollmentStatusModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeGroupEnrollmentStatusModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <h3 id="groupEnrollmentStatusTitle" class="text-xl font-black text-zinc-900"></h3>
            <p id="groupEnrollmentStatusTarget" class="mt-2 text-base font-extrabold text-zinc-800"></p>
            <p id="groupEnrollmentStatusDesc" class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-bold text-amber-900"></p>
            <form id="groupEnrollmentStatusForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
                @csrf
                @method('PATCH')
                <input type="hidden" id="groupEnrollmentStatusValue" name="status" value="stopped">
                <button type="button" onclick="closeGroupEnrollmentStatusModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" id="groupEnrollmentStatusConfirmBtn" class="min-h-[48px] rounded-xl bg-amber-600 px-5 text-sm font-extrabold text-white hover:bg-amber-700 cursor-pointer">{{ __('Confirmer') }}</button>
            </form>
        </div>
    </div>

    <!-- Tactile Remove Student from Group Confirmation Modal -->
    <div id="removeStudentConfirmModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeRemoveStudentModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <h3 class="text-xl font-black text-zinc-900">{{ __('Retirer cet élève du groupe ?') }}</h3>
            <p id="removeStudentTarget" class="mt-2 text-base font-extrabold text-zinc-800"></p>
            <p class="mt-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs font-bold text-red-800">
                {{ __('L\'inscription de cet élève à ce groupe sera supprimée. Pour conserver son historique dans le tableau mensuel, préférez le bouton Arrêter.') }}
            </p>
            <form method="POST" action="{{ route('admin.groups.remove-student') }}" class="mt-5 flex justify-end gap-2.5">
                @csrf
                <input type="hidden" id="removeStudentClassId" name="class_id" value="">
                <input type="hidden" id="removeStudentStudentId" name="student_id" value="">
                <button type="button" onclick="closeRemoveStudentModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Retirer') }}</button>
            </form>
        </div>
    </div>

    <!-- Tactile Delete Group Modal -->
    <div id="deleteGroupModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeDeleteGroupModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <h3 class="text-xl font-black text-zinc-900">{{ __('Supprimer ce groupe ?') }}</h3>
            <p id="delete-group-name" class="mt-2 text-base font-extrabold text-zinc-800"></p>
            <p id="delete-group-warning" class="mt-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs font-bold text-red-800"></p>
            <form id="deleteGroupForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeDeleteGroupModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Confirmer la suppression') }}</button>
            </form>
        </div>
    </div>
</x-layouts.admin>
