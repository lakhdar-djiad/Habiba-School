<x-layouts.admin :title="__('Emplois du Temps')" :user="auth()->user()" :current-route="'admin.schedule.index'">
    <div class="mx-auto w-full max-w-7xl space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between bg-white p-6 rounded-3xl border border-zinc-200 shadow-xs">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight md:text-4xl text-zinc-900 leading-tight">{{ __('Emplois du Temps') }}</h1>
                <p class="mt-1.5 text-sm text-zinc-500">
                    {{ __('Consultez et filtrez la liste globale des créneaux horaires par groupe, enseignant ou salle.') }}
                </p>
            </div>

            <a
                href="{{ route('admin.schedule.timetable-hub') }}"
                class="inline-flex items-center justify-center gap-2.5 rounded-2xl px-6 py-3.5 text-sm font-extrabold text-white bg-gradient-to-r from-[#006A41] to-[#034C3C] hover:from-[#034C3C] hover:to-[#004A2D] shadow-md hover:shadow-lg transition-all duration-200 transform hover:-translate-y-0.5"
            >
                <svg class="h-5 w-5 text-white/90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>📅 {{ __('HUB EMPLOIS DU TEMPS') }}</span>
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border px-4 py-3 text-sm font-semibold bg-green-50 border-green-200 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border px-4 py-3 bg-red-50 border-red-200 text-red-800">
                <ul class="list-disc space-y-1 pl-5 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-zinc-200 p-5 bg-white shadow-xs">
            <h2 class="mb-4 text-lg font-bold text-zinc-800">{{ __('Filtrer les Créneaux') }}</h2>

            <form method="GET" action="{{ route('admin.schedule.index') }}" class="grid gap-4 md:grid-cols-3 xl:grid-cols-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-zinc-500">{{ __('Enseignant') }}</label>
                    <select name="teacher_id" class="w-full rounded-xl border border-zinc-200 px-4 py-2.5 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Tous') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected($selectedTeacherId === $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-zinc-500">Groupe</label>
                    <select name="class_id" class="w-full rounded-xl border border-zinc-200 px-4 py-2.5 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Tous') }}</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}" @selected($selectedClassId === $group->id)>
                                {{ $group->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-zinc-500">Salle</label>
                    <select name="room_id" class="w-full rounded-xl border border-zinc-200 px-4 py-2.5 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Toutes') }}</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}" @selected($selectedRoomId === $room->id)>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-zinc-500">Jour</label>
                    <select name="day" class="w-full rounded-xl border border-zinc-200 px-4 py-2.5 text-sm bg-zinc-50 focus:bg-white outline-none">
                        <option value="">{{ __('Tous') }}</option>
                        @foreach(['samedi' => 'Samedi', 'dimanche' => 'Dimanche', 'lundi' => 'Lundi', 'mardi' => 'Mardi', 'mercredi' => 'Mercredi', 'jeudi' => 'Jeudi', 'vendredi' => 'Vendredi'] as $dayKey => $dayLabel)
                            <option value="{{ $dayKey }}" @selected($selectedDay === $dayKey)>{{ $dayLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-xl px-5 py-2.5 text-sm font-bold text-white bg-[#006A41] hover:bg-[#034C3C] transition cursor-pointer">{{ __('Filtrer') }}</button>
                    <a href="{{ route('admin.schedule.index') }}" class="rounded-xl border border-zinc-200 px-4 py-2.5 text-sm font-semibold text-zinc-600 hover:bg-zinc-50">{{ __('Réinitialiser') }}</a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-5 bg-zinc-50/50">
                <h2 class="text-lg font-bold text-zinc-800">{{ __('Créneaux Actuels') }}</h2>
                <span class="rounded-full px-3 py-1 text-xs font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">{{ $schedules->total() }} Créneau(x)</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 border-collapse">
                    <thead>
                        <tr class="bg-zinc-100/80">
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-zinc-600 border-r border-zinc-200">Jour</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-zinc-600 border-r border-zinc-200">{{ __('Horaire') }}</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-zinc-600 border-r border-zinc-200">Groupe</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-zinc-600 border-r border-zinc-200">{{ __('Enseignant') }}</th>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-zinc-600 border-r border-zinc-200">Salle</th>
                            <th class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-zinc-600">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 bg-white">
                        @forelse($schedules as $schedule)
                            <tr class="hover:bg-emerald-50/30 transition-colors">
                                <td class="px-6 py-4 text-sm font-bold text-zinc-800 border-r border-zinc-200 bg-zinc-50/30">
                                    <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-extrabold bg-zinc-200/70 text-zinc-800">
                                        {{ $schedule->day_of_week ? (['monday'=>__('Lundi'),'tuesday'=>__('Mardi'),'wednesday'=>__('Mercredi'),'thursday'=>__('Jeudi'),'friday'=>__('Vendredi'),'saturday'=>__('Samedi'),'sunday'=>__('Dimanche')][strtolower((string) $schedule->day_of_week)] ?? ucfirst((string) $schedule->day_of_week)) : __('Optionnel') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-semibold text-zinc-700 border-r border-zinc-200">
                                    @if($schedule->start_time || $schedule->end_time)
                                        ⏱️ {{ $schedule->start_time ? \Carbon\Carbon::parse($schedule->start_time)->format('H:i') : '--:--' }} - {{ $schedule->end_time ? \Carbon\Carbon::parse($schedule->end_time)->format('H:i') : '--:--' }}
                                    @else
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm font-bold text-zinc-800 border-r border-zinc-200">
                                    {{ $schedule->class?->display_name ?? ('Groupe #' . $schedule->class_id) }}
                                    <span class="text-xs font-normal text-zinc-400">({{ $schedule->class?->course?->code ?? 'N/A' }})</span>
                                </td>
                                <td class="px-6 py-4 text-sm text-zinc-700 border-r border-zinc-200">
                                    👤 {{ $schedule->class?->teacher?->name ?? 'Non assigné' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-zinc-700 border-r border-zinc-200">
                                    🚪 <span class="font-semibold">{{ $schedule->room?->name ?? 'Sans salle' }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            onclick="openEditScheduleModal(this)"
                                            data-id="{{ $schedule->id }}"
                                            data-class-id="{{ $schedule->class_id }}"
                                            data-room-id="{{ $schedule->room_id }}"
                                            data-day="{{ $schedule->day_of_week ?? '' }}"
                                            data-start="{{ $schedule->start_time ? \Carbon\Carbon::parse($schedule->start_time)->format('H:i') : '' }}"
                                            data-end="{{ $schedule->end_time ? \Carbon\Carbon::parse($schedule->end_time)->format('H:i') : '' }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition hover:bg-zinc-100 text-zinc-500"
                                            title="{{ __('Modifier') }}"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>

                                        <form method="POST" action="{{ route('admin.schedule.destroy', $schedule) }}" onsubmit="return confirm('Supprimer ce créneau ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition hover:bg-red-50 text-red-600" title="{{ __('Supprimer') }}">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12M9 7V4h6v3m-7 4v6m4-6v6m5 4H7a2 2 0 01-2-2V7h14v12a2 2 0 01-2 2z"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-zinc-400">{{ __('Aucun créneau horaire trouvé.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t px-6 py-4" style="border-color: #F1F5F9;">
                {{ $schedules->links() }}
            </div>
        </section>
    </div>

    <div id="editScheduleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this){closeEditScheduleModal()}">
        <div class="w-full max-w-2xl rounded-2xl p-6" style="background-color: #FFFFFF;" onclick="event.stopPropagation()">
            <div class="mb-5 flex items-center justify-between">
                <h3 class="text-xl font-bold" style="color: #181D19;">{{ __('Modifier le Créneau') }}</h3>
                <button type="button" onclick="closeEditScheduleModal()" class="rounded-lg p-2 hover:bg-gray-100">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #64748B;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="editScheduleForm" method="POST" action="" class="grid gap-4 md:grid-cols-2">
                @csrf
                @method('PATCH')

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase" style="color: #3F4941;">Groupe</label>
                    <select id="edit_class_id" name="class_id" required class="w-full rounded-xl border px-4 py-2.5 text-sm" style="border-color: #E2E8F0;">
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}">
                                {{ $group->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase" style="color: #3F4941;">{{ __('Enseignant') }}</label>
                    <div class="rounded-xl border px-4 py-2.5 text-sm" style="border-color: #E2E8F0; background-color: #F8FAFC; color: #3F4941;">
                        {{ __('L\'enseignant est géré depuis le groupe sélectionné.') }}
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase" style="color: #3F4941;">Salle</label>
                    <select id="edit_room_id" name="room_id" class="w-full rounded-xl border px-4 py-2.5 text-sm" style="border-color: #E2E8F0;">
                        <option value="">{{ __('Sans salle') }}</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}">{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase" style="color: #3F4941;">{{ __('Jour (Optionnel)') }}</label>
                    <select id="edit_day_of_week" name="day_of_week" class="w-full rounded-xl border px-4 py-2.5 text-sm" style="border-color: #E2E8F0;">
                        <option value="">{{ __('Aucun / Optionnel') }}</option>
                        @foreach(['saturday' => __('Samedi'), 'sunday' => __('Dimanche'), 'monday' => __('Lundi'), 'tuesday' => __('Mardi'), 'wednesday' => __('Mercredi'), 'thursday' => __('Jeudi'), 'friday' => __('Vendredi')] as $dayKey => $dayLabel)
                            <option value="{{ $dayKey }}">{{ $dayLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase" style="color: #3F4941;">{{ __('Début') }}</label>
                    <input id="edit_start_time" name="start_time" type="time" class="w-full rounded-xl border px-4 py-2.5 text-sm" style="border-color: #E2E8F0;">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase" style="color: #3F4941;">{{ __('Fin') }}</label>
                    <input id="edit_end_time" name="end_time" type="time" class="w-full rounded-xl border px-4 py-2.5 text-sm" style="border-color: #E2E8F0;">
                </div>

                <div class="md:col-span-2 mt-2 flex justify-end gap-3">
                    <button type="button" onclick="closeEditScheduleModal()" class="rounded-xl border px-4 py-2.5 text-sm font-semibold" style="border-color: #E2E8F0; color: #3F4941;">{{ __('Annuler') }}</button>
                    <button type="submit" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-white" style="background-color: #2D8C5E;">{{ __('Sauvegarder') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditScheduleModal(button) {
            const modal = document.getElementById('editScheduleModal');
            const form = document.getElementById('editScheduleForm');

            if (!modal || !form || !button) {
                return;
            }

            const scheduleId = button.getAttribute('data-id');
            form.action = @json(route('admin.schedule.update', ['schedule' => '__ID__'])).replace('__ID__', scheduleId);

            const classId = button.getAttribute('data-class-id') || '';
            const roomId = button.getAttribute('data-room-id') || '';
            const day = button.getAttribute('data-day') || '';
            const start = button.getAttribute('data-start') || '';
            const end = button.getAttribute('data-end') || '';

            document.getElementById('edit_class_id').value = classId;
            document.getElementById('edit_room_id').value = roomId;
            document.getElementById('edit_day_of_week').value = day;
            document.getElementById('edit_start_time').value = start;
            document.getElementById('edit_end_time').value = end;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditScheduleModal() {
            const modal = document.getElementById('editScheduleModal');
            if (!modal) {
                return;
            }

            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-layouts.admin>
