<x-layouts.admin :title="__('Hub Horaires & Emplois du Temps')" :user="auth()->user()" :current-route="'admin.schedule.index'" :hide-sidebar="true">
    <div class="mx-auto w-full max-w-full px-2 lg:px-6 space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight md:text-4xl" style="color: #181D19; letter-spacing: -0.9px;">
                    Hub Horaires
                </h1>
                <p class="mt-2 text-base" style="color: #3F4941;">
                    Consultez l'emploi du temps par salle, groupe, enseignant ou étudiant depuis un espace unique.
                </p>
            </div>

            <a
                href="{{ route('admin.schedule.index') }}"
                class="inline-flex items-center rounded-xl border px-4 py-2 text-sm font-semibold transition hover:bg-gray-50"
                style="border-color: #D1D5DB; color: #1A1B22;"
            >
                Retour aux Emplois du Temps
            </a>
        </div>

        <section class="rounded-3xl border p-5" style="background: #FFFFFF; border-color: #F1F5F9;">
            @php
                $modes = [
                    'rooms' => 'Planning Salles',
                    'classes' => 'Planning Groupes',
                    'teacher' => 'Planning Enseignants',
                    'student' => 'Planning Étudiants',
                ];
            @endphp

            <div class="mb-5 flex flex-wrap gap-2">
                @foreach($modes as $modeKey => $modeLabel)
                    @if($mode === $modeKey)
                        <a
                            href="{{ route('admin.schedule.timetable-hub', ['mode' => $modeKey]) }}"
                            class="rounded-xl border px-3.5 py-2 text-sm font-semibold transition"
                            style="background: #2D8C5E; color: white; border-color: #2D8C5E;"
                        >
                            {{ $modeLabel }}
                        </a>
                    @else
                        <a
                            href="{{ route('admin.schedule.timetable-hub', ['mode' => $modeKey]) }}"
                            class="rounded-xl border px-3.5 py-2 text-sm font-semibold transition"
                            style="background: white; color: #3F4941; border-color: #D1D5DB;"
                        >
                            {{ $modeLabel }}
                        </a>
                    @endif
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.schedule.timetable-hub') }}" class="space-y-5">
                <input type="hidden" name="mode" value="{{ $mode }}">

                <div class="grid gap-4 md:grid-cols-4">
                    @if($mode === 'teacher')
                        <div>
                            <label for="teacher_id" class="mb-1 block text-xs font-semibold" style="color: #3F4941;">{{ __('Enseignant') }}</label>
                            <select id="teacher_id" name="teacher_id" class="w-full rounded-xl border px-3 py-2 text-sm" style="border-color: #D1D5DB; color: #1A1B22; background: #fff;">
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected((int) $selectedTeacherId === (int) $teacher->id)>{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($mode === 'student')
                        <div>
                            <label for="student_id" class="mb-1 block text-xs font-semibold" style="color: #3F4941;">Étudiant</label>
                            <select id="student_id" name="student_id" class="w-full rounded-xl border px-3 py-2 text-sm" style="border-color: #D1D5DB; color: #1A1B22; background: #fff;">
                                <option value="">Sélectionner un étudiant</option>
                                @foreach($students as $student)
                                    <option value="{{ $student->id }}" @selected((int) $selectedStudentId === (int) $student->id)>{{ $student->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($mode === 'classes')
                        <div>
                            <label for="class_id" class="mb-1 block text-xs font-semibold" style="color: #3F4941;">Groupe / Cours</label>
                            <select id="class_id" name="class_id" class="w-full rounded-xl border px-3 py-2 text-sm" style="border-color: #D1D5DB; color: #1A1B22; background: #fff;">
                                <option value="">{{ __('Sélectionner un groupe') }}</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" @selected((int) $selectedClassId === (int) $class->id)>
                                        {{ $class->display_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label for="room_id" class="mb-1 block text-xs font-semibold" style="color: #3F4941;">Salle</label>
                            <select id="room_id" name="room_id" class="w-full rounded-xl border px-3 py-2 text-sm" style="border-color: #D1D5DB; color: #1A1B22; background: #fff;">
                                <option value="">Toutes les salles</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}" @selected((int) $selectedRoomId === (int) $room->id)>{{ $room->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex items-end gap-2">
                        <button type="submit" class="rounded-xl px-4 py-2 text-sm font-semibold text-white" style="background: #2D8C5E;">
                            {{ __('Appliquer') }}
                        </button>
                        <a href="{{ route('admin.schedule.timetable-hub', ['mode' => $mode]) }}" class="rounded-xl border px-4 py-2 text-sm font-semibold" style="border-color: #D1D5DB; color: #3F4941;">
                            {{ __('Réinitialiser') }}
                        </a>
                    </div>
                </div>
            </form>
        </section>

        <section class="rounded-3xl border p-5" style="background: #FFFFFF; border-color: #F1F5F9;">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xl font-bold" style="color: #181D19;">Emploi du Temps</h2>
                <p class="text-sm font-semibold" style="color: #64748B;">{{ $totalSchedules }} créneau(x)</p>
            </div>

            @if($mode === 'student' && $selectedStudentId === null)
                <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold" style="background-color: #FEFCE8; border-color: #FDE68A; color: #92400E;">
                    Sélectionnez un étudiant pour afficher son emploi du temps.
                </div>
            @endif

            @if($mode === 'teacher' && $selectedTeacherId === null)
                <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold" style="background-color: #FEFCE8; border-color: #FDE68A; color: #92400E;">
                    Sélectionnez un enseignant pour afficher son emploi du temps.
                </div>
            @endif

            @if($mode === 'classes' && $selectedClassId === null)
                <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold" style="background-color: #FEFCE8; border-color: #FDE68A; color: #92400E;">
                    Sélectionnez un groupe pour afficher son emploi du temps.
                </div>
            @endif

            @if(collect($timeSlots)->isEmpty())
                <div class="rounded-xl border px-4 py-3 text-sm font-semibold" style="background-color: #FEFCE8; border-color: #FDE68A; color: #92400E;">
                    Aucun créneau horaire correspondant aux filtres sélectionnés.
                </div>
            @else
                <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white shadow-sm">
                    <table class="w-full text-sm border-collapse table-fixed">
                        <thead>
                            <tr class="bg-zinc-50 border-b border-zinc-200">
                                <th class="py-3 text-center font-bold text-zinc-500 uppercase text-xs tracking-wider border-r border-zinc-200 w-20 sm:w-24">
                                    {{ __('Horaire') }}
                                </th>
                                @foreach($visibleDays as $day)
                                    <th class="px-1 py-3 text-center font-bold text-zinc-700 text-xs sm:text-sm border-r border-zinc-200 last:border-r-0">
                                        {{ ['monday'=>'Lundi','tuesday'=>'Mardi','wednesday'=>'Mercredi','thursday'=>'Jeudi','friday'=>'Vendredi','saturday'=>'Samedi','sunday'=>'Dimanche'][$day] ?? ucfirst($day) }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            @foreach($timeSlots as $slot)
                                <tr class="hover:bg-zinc-50/50 transition-colors duration-150">
                                    <td class="px-1 py-2 sm:px-2 align-middle font-semibold text-zinc-600 text-center border-r border-zinc-200 bg-zinc-50/30 text-xs sm:text-sm">
                                        {{ \Carbon\Carbon::parse($slot['start_time'])->format('H:i') }} <br>
                                        <span class="text-[10px] sm:text-xs text-zinc-400 font-medium">{{ \Carbon\Carbon::parse($slot['end_time'])->format('H:i') }}</span>
                                    </td>
                                    @foreach($visibleDays as $day)
                                        @php
                                            $items = $scheduleGrid[$day][$slot['key']] ?? collect();
                                        @endphp
                                        <td class="px-1 py-1 sm:px-2 sm:py-2 align-top border-r border-zinc-200 last:border-r-0 relative group">
                                            @if($items->isEmpty())
                                                <div class="h-full min-h-[40px] flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                                    <span class="text-xs text-zinc-300 font-medium">+</span>
                                                </div>
                                            @else
                                                <div class="space-y-1.5">
                                                    @foreach($items as $schedule)
                                                        <div class="rounded-lg bg-emerald-50/50 border border-emerald-100 p-1.5 sm:p-2 shadow-sm hover:shadow-md hover:bg-emerald-50 transition-all duration-200 relative overflow-hidden">
                                                            <!-- Decorative left accent line -->
                                                            <div class="absolute left-0 top-0 bottom-0 w-1 bg-emerald-400 rounded-l-lg"></div>
                                                            
                                                            <div class="pl-1.5">
                                                                <p class="text-[11px] sm:text-xs font-bold text-emerald-900 leading-tight mb-0.5 truncate" title="{{ $schedule->class?->display_name ?? 'Cours' }}">
                                                                    {{ $schedule->class?->display_name ?? 'Cours' }}
                                                                </p>
                                                                <div class="flex flex-col gap-0.5 text-[10px] sm:text-[11px] leading-tight">
                                                                    <p class="font-medium text-emerald-600/80 truncate">
                                                                        <span class="font-semibold text-emerald-700" title="{{ $schedule->room?->name ?? 'À définir' }}">{{ $schedule->room?->name ?? 'À définir' }}</span>
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts.admin>
