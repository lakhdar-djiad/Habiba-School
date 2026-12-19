<x-layouts.admin :title="__('Présences')" :current-route="'admin.attendance'">
    <!-- Floating Toast (compact, non-blocking) -->
    <div id="attendance-toast" class="fixed top-4 right-4 z-[70] hidden pointer-events-none">
        <div id="attendance-toast-box" class="flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-white shadow-xl border border-emerald-500 font-extrabold text-sm">
            <svg class="h-4 w-4 shrink-0 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.8" d="M5 13l4 4L19 7"/></svg>
            <span id="attendance-toast-msg">{{ __('Enregistré ✓') }}</span>
        </div>
    </div>

    <div id="attendance-workstation" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="space-y-4">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Ultra-Compact Top Date & Action Bar (1 row above the fold on 11.6") -->
        <section class="rounded-2xl border-2 border-zinc-200 bg-white px-3.5 py-3 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <!-- Left: Date Navigation + Big Active Date -->
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        id="btn-date-prev"
                        class="att-fast-btn inline-flex min-h-[48px] min-w-[48px] items-center justify-center rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-black text-zinc-800 hover:bg-zinc-100 cursor-pointer"
                        title="{{ __('Jour précédent') }}"
                        aria-label="{{ __('Jour précédent') }}"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="{{ $isRtl ? 'M9 5l7 7-7 7' : 'M15 19l-7-7 7-7' }}"/></svg>
                    </button>

                    <div class="flex flex-wrap items-center gap-2 px-1">
                        <span id="global-date-label" class="text-xl sm:text-2xl font-black tracking-tight text-zinc-900 leading-none">
                            {{ $initialPayload['date_formatted'] }}
                        </span>
                        <span id="global-date-badge" class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-black uppercase tracking-wide"></span>
                    </div>

                    <button
                        type="button"
                        id="btn-date-next"
                        class="att-fast-btn inline-flex min-h-[48px] min-w-[48px] items-center justify-center rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-black text-zinc-800 hover:bg-zinc-100 cursor-pointer"
                        title="{{ __('Jour suivant') }}"
                        aria-label="{{ __('Jour suivant') }}"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="{{ $isRtl ? 'M15 19l-7-7 7-7' : 'M9 5l7 7-7 7' }}"/></svg>
                    </button>

                    <input
                        type="date"
                        id="global-date-input"
                        value="{{ $initialPayload['date'] }}"
                        class="min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-extrabold text-zinc-900 outline-none focus:border-[#006A41] focus:bg-white cursor-pointer"
                        aria-label="{{ __('Sélectionner une date') }}"
                    >

                    <button
                        type="button"
                        id="btn-date-today"
                        class="att-fast-btn inline-flex min-h-[48px] items-center justify-center rounded-xl border-2 border-[#006A41] bg-[#006A41] px-4 text-sm font-extrabold text-white hover:bg-[#034C3C] cursor-pointer"
                    >
                        {{ __("Aujourd'hui") }}
                    </button>
                </div>

                <!-- Right: Loading Indicator + Collapsible All-Groups Toggle + Add Session -->
                <div class="flex flex-wrap items-center gap-2">
                    <span id="header-loading-indicator" class="hidden items-center gap-1.5 rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-extrabold text-emerald-800">
                        <span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></span>
                    </span>

                    <button
                        type="button"
                        id="btn-toggle-all-groups"
                        class="att-fast-btn inline-flex min-h-[48px] items-center justify-center gap-2 rounded-xl border-2 border-zinc-200 bg-white px-3.5 text-sm font-extrabold text-zinc-800 hover:bg-zinc-100 cursor-pointer"
                        title="{{ __('Afficher / masquer tous les groupes') }}"
                    >
                        <svg class="h-5 w-5 text-zinc-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h10"/></svg>
                        <span>{{ __('Tous les groupes') }}</span>
                        <span id="all-groups-btn-count" class="rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-black text-zinc-700">{{ count($initialPayload['all_groups']) }}</span>
                    </button>

                    <button
                        type="button"
                        id="btn-open-session-modal"
                        class="att-fast-btn inline-flex min-h-[48px] items-center justify-center gap-2 rounded-xl bg-[#006A41] px-4 text-base font-extrabold text-white shadow-xs hover:bg-[#034C3C] cursor-pointer"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M12 4v16m8-8H4"/></svg>
                        <span>{{ __('Ajouter une séance') }}</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Main High-Speed Grid: Compact/Collapsible Left All-Groups Column (closed by default) + Full Workspace -->
        <div id="att-workstation-grid" class="att-workstation-grid att-groups-hidden">
            <!-- Left Column: All Groups (Compact & 1-tap Collapsible) -->
            <aside id="all-groups-column" class="rounded-2xl border-2 border-zinc-200 bg-white p-3 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <h2 class="text-sm font-black uppercase tracking-wide text-zinc-700">
                        {{ __('Tous les groupes') }}
                    </h2>
                    <button
                        type="button"
                        onclick="toggleAllGroupsColumn(true)"
                        class="att-fast-btn inline-flex h-9 w-9 items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-100 font-black text-lg cursor-pointer"
                        title="{{ __('Masquer') }}"
                        aria-label="{{ __('Masquer') }}"
                    >×</button>
                </div>

                <input
                    type="text"
                    id="all-groups-filter"
                    placeholder="{{ __('Filtrer par prof ou matière...') }}"
                    class="mb-2.5 w-full min-h-[44px] rounded-xl border border-zinc-300 bg-zinc-50 px-3 text-sm font-semibold text-zinc-900 outline-none focus:border-[#006A41] focus:bg-white"
                >

                <div id="all-groups-list" class="space-y-1.5 max-h-[68vh] overflow-y-auto"></div>
            </aside>

            <!-- Right Column: Groups of the Day + Selected Group High-Speed Panel -->
            <div class="min-w-0 space-y-4">
                <!-- Groups Having Class on Selected Date (Auto-collapses when a group is opened) -->
                <section id="day-groups-section" class="rounded-2xl border-2 border-zinc-200 bg-white shadow-xs overflow-hidden">
                    <button
                        type="button"
                        id="btn-toggle-day-groups"
                        onclick="toggleDayGroupsCollapsed()"
                        aria-expanded="true"
                        class="att-fast-btn flex w-full min-h-[54px] flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 text-start hover:bg-zinc-50/80 cursor-pointer"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-3 w-3 rounded-full bg-emerald-500"></span>
                            <h2 class="text-lg sm:text-xl font-black text-zinc-900 leading-tight">
                                {{ __('Groupes ayant cours ce jour') }}
                            </h2>
                            <span id="day-groups-count" class="inline-flex min-w-[2rem] items-center justify-center rounded-full bg-[#006A41] px-2.5 py-0.5 text-sm font-black text-white">0</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="day-date-short-pill" class="rounded-lg bg-zinc-100 px-2.5 py-1 text-xs font-extrabold text-zinc-600"></span>
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-zinc-200 bg-zinc-50 text-zinc-700">
                                <svg id="day-groups-chevron" class="h-5 w-5 transition-transform duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </span>
                        </div>
                    </button>

                    <div id="day-groups-body" class="border-t border-zinc-100 p-3.5">
                        <div id="day-active-groups" class="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-3"></div>
                        <div id="day-inactive-exceptions" class="mt-2.5 hidden space-y-2 border-t border-zinc-100 pt-2.5"></div>
                    </div>
                </section>

                <!-- Selected Group Workspace (KPIs + 2 Big Mode Tabs + Daily Call / Monthly Register) -->
                <section id="selected-group-panel" class="rounded-2xl border-2 border-zinc-200 bg-white p-4 shadow-xs min-w-0"></section>
            </div>
        </div>
    </div>

    <!-- Modal: Add Extra Session / Move Session Temporarily -->
    <div id="sessionExceptionModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeSessionModal()}">
        <div class="w-full max-w-xl rounded-2xl bg-white p-5 sm:p-6 shadow-2xl" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between border-b border-zinc-100 pb-3 mb-4">
                <h3 class="text-xl font-black text-zinc-900">{{ __('Gérer une séance ponctuelle') }}</h3>
                <button type="button" onclick="closeSessionModal()" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 text-2xl font-bold cursor-pointer" aria-label="{{ __('Fermer') }}">×</button>
            </div>

            <!-- 2 Big Tactile Tabs -->
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-zinc-100 p-1.5 mb-4">
                <button
                    type="button"
                    id="tab-btn-extra"
                    onclick="switchSessionModalTab('extra')"
                    class="att-fast-btn min-h-[48px] rounded-lg px-3 text-sm sm:text-base font-extrabold cursor-pointer bg-[#006A41] text-white shadow-xs"
                >
                    + {{ __('Séance supplémentaire') }}
                </button>
                <button
                    type="button"
                    id="tab-btn-move"
                    onclick="switchSessionModalTab('move')"
                    class="att-fast-btn min-h-[48px] rounded-lg px-3 text-sm sm:text-base font-extrabold cursor-pointer text-zinc-700 hover:bg-white/80"
                >
                    ⇄ {{ __('Déplacer une séance') }}
                </button>
            </div>

            <div id="session-modal-error" class="hidden mb-4 rounded-xl border-2 border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-bold text-red-700"></div>

            <!-- Tab 1: Extra Session -->
            <form id="extra-session-form" class="space-y-4">
                <div>
                    <label for="extra-class-id" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Groupe') }} *</label>
                    <select id="extra-class-id" name="class_id" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none"></select>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="extra-date" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Date') }} *</label>
                        <input id="extra-date" name="date" type="date" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                    <div>
                        <label for="extra-start-time" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Début') }}</label>
                        <input id="extra-start-time" name="start_time" type="time" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                    <div>
                        <label for="extra-end-time" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Fin') }}</label>
                        <input id="extra-end-time" name="end_time" type="time" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="extra-room-id" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Salle (Optionnel)') }}</label>
                        <select id="extra-room-id" name="room_id" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-semibold text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                            <option value="">{{ __('Salle habituelle / Sans salle') }}</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="extra-note" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Motif (Optionnel)') }}</label>
                        <input id="extra-note" name="note" type="text" maxlength="255" placeholder="{{ __('Ex: Rattrapage, révision examen...') }}" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-semibold text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeSessionModal()" class="att-fast-btn min-h-[48px] rounded-xl border-2 border-zinc-200 px-4 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                    <button type="submit" id="extra-submit-btn" class="att-fast-btn min-h-[48px] rounded-xl bg-[#006A41] px-5 text-base font-extrabold text-white hover:bg-[#034C3C] cursor-pointer">{{ __('Ajouter la séance') }}</button>
                </div>
            </form>

            <!-- Tab 2: Move Session Temporarily -->
            <form id="move-session-form" class="hidden space-y-4">
                <div>
                    <label for="move-class-id" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Groupe') }} *</label>
                    <select id="move-class-id" name="class_id" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none"></select>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="move-original-select" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Séance d\'origine à déplacer') }} *</label>
                        <select id="move-original-select" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none"></select>
                        <input id="move-original-date" name="original_date" type="date" required class="mt-2 w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>

                    <div>
                        <label for="move-target-date" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Nouvelle date') }} *</label>
                        <input id="move-target-date" name="target_date" type="date" required class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-base font-bold text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="move-start-time" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Début') }}</label>
                        <input id="move-start-time" name="start_time" type="time" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-bold text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                    <div>
                        <label for="move-end-time" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Fin') }}</label>
                        <input id="move-end-time" name="end_time" type="time" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-bold text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                    <div>
                        <label for="move-room-id" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Salle') }}</label>
                        <select id="move-room-id" name="room_id" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-semibold text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                            <option value="">{{ __('Salle habituelle') }}</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="move-note" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Motif (Optionnel)') }}</label>
                    <input id="move-note" name="note" type="text" maxlength="255" placeholder="{{ __('Ex: Jour férié, empêchement du professeur...') }}" class="w-full min-h-[48px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3 text-sm font-semibold text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeSessionModal()" class="att-fast-btn min-h-[48px] rounded-xl border-2 border-zinc-200 px-4 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                    <button type="submit" id="move-submit-btn" class="att-fast-btn min-h-[48px] rounded-xl bg-[#006A41] px-5 text-base font-extrabold text-white hover:bg-[#034C3C] cursor-pointer">{{ __('Déplacer la séance') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Tactile Stop / Reactivate Enrollment Confirmation (no note field) -->
    <div id="enrollmentStatusModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeEnrollmentStatusModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-5 sm:p-6 shadow-2xl" onclick="event.stopPropagation()">
            <div class="flex items-start justify-between gap-3">
                <h3 id="att-enroll-status-title" class="text-xl font-black text-zinc-900"></h3>
                <button type="button" onclick="closeEnrollmentStatusModal()" class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 text-2xl font-bold cursor-pointer" aria-label="{{ __('Fermer') }}">×</button>
            </div>
            <p id="att-enroll-status-target" class="mt-2 text-base font-extrabold text-zinc-800"></p>
            <p id="att-enroll-status-desc" class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-bold text-amber-900"></p>
            <div class="mt-5 flex justify-end gap-2.5">
                <button type="button" onclick="closeEnrollmentStatusModal()" class="att-fast-btn min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="button" id="att-enroll-status-confirm" onclick="confirmEnrollmentStatusChange()" class="att-fast-btn min-h-[48px] rounded-xl bg-amber-600 px-5 text-sm font-extrabold text-white hover:bg-amber-700 cursor-pointer">{{ __('Confirmer') }}</button>
            </div>
        </div>
    </div>

    <!-- Modal: Tactile Quick Pay from Appel du jour (cash silently, live FIFO refresh, thermal receipt) -->
    <div id="quickPayModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-[60] hidden items-center justify-center overflow-y-auto bg-black/55 p-4" onclick="if(event.target===this){closeQuickPayModal()}">
        <div class="w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-2xl bg-white p-5 sm:p-6 shadow-2xl" onclick="event.stopPropagation()">
            <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3 mb-4">
                <div class="min-w-0">
                    <h3 class="text-xl font-black text-zinc-900">{{ __('Encaisser un paiement') }}</h3>
                    <p id="qpay-student-label" class="mt-0.5 text-base font-extrabold text-[#006A41] truncate"></p>
                    <p id="qpay-group-label" class="text-xs font-bold text-zinc-500 truncate"></p>
                </div>
                <button type="button" onclick="closeQuickPayModal()" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 text-2xl font-bold cursor-pointer" aria-label="{{ __('Fermer') }}">×</button>
            </div>

            <!-- Current Student Situation Snapshot -->
            <div class="mb-4 grid grid-cols-3 gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-center">
                <div>
                    <p class="text-[11px] font-bold uppercase text-zinc-500">{{ __('Tarif / séance') }}</p>
                    <p id="qpay-unit-price-val" class="mt-0.5 text-sm font-black text-zinc-900">0 DA</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase text-zinc-500">{{ __('Crédit actuel') }}</p>
                    <p id="qpay-credit-val" class="mt-0.5 text-sm font-black text-emerald-700">0</p>
                </div>
                <div>
                    <p id="qpay-balance-lbl" class="text-[11px] font-bold uppercase text-zinc-500">{{ __('Reste à payer') }}</p>
                    <p id="qpay-balance-val" class="mt-0.5 text-sm font-black text-amber-700">0 DA</p>
                </div>
            </div>

            <!-- 2 Tactile Input Mode Tabs: Par séances | Par montant (DA) -->
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-zinc-100 p-1.5 mb-4">
                <button
                    type="button"
                    id="qpay-tab-sessions"
                    onclick="switchQuickPayMode('sessions')"
                    class="att-fast-btn min-h-[46px] rounded-lg px-3 text-sm font-extrabold cursor-pointer bg-[#006A41] text-white shadow-xs"
                >
                    {{ __('Par nombre de séances') }}
                </button>
                <button
                    type="button"
                    id="qpay-tab-amount"
                    onclick="switchQuickPayMode('amount')"
                    class="att-fast-btn min-h-[46px] rounded-lg px-3 text-sm font-extrabold cursor-pointer text-zinc-700 hover:bg-white/80"
                >
                    {{ __('Par montant (DA)') }}
                </button>
            </div>

            <div id="qpay-error" class="hidden mb-3 rounded-xl border-2 border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-bold text-red-700"></div>
            <div id="qpay-success" class="hidden mb-3 rounded-xl border-2 border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-extrabold text-emerald-800"></div>

            <form id="quick-pay-form" class="space-y-4">
                <input type="hidden" id="qpay-student-id" value="">
                <input type="hidden" id="qpay-class-id" value="">

                <!-- Quick session presets (visible in sessions mode) -->
                <div id="qpay-presets-wrap" class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-extrabold uppercase text-zinc-500">{{ __('Raccourcis') }} :</span>
                    @foreach([1, 2, 4, 8] as $preset)
                        <button
                            type="button"
                            onclick="applyQuickPayPreset({{ $preset }})"
                            class="att-fast-btn min-h-[44px] min-w-[54px] rounded-xl border-2 border-emerald-200 bg-emerald-50 px-3 text-sm font-black text-[#006A41] hover:bg-emerald-100 cursor-pointer"
                        >
                            {{ $preset }} {{ $preset > 1 ? __('séances') : __('séance') }}
                        </button>
                    @endforeach
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="qpay-sessions" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Nombre de séances') }} *</label>
                        <input
                            id="qpay-sessions"
                            name="sessions_purchased"
                            type="number"
                            min="0"
                            max="500"
                            step="1"
                            value="4"
                            required
                            class="w-full min-h-[50px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 text-lg font-black text-zinc-900 focus:bg-white focus:border-[#006A41] outline-none"
                        >
                    </div>
                    <div>
                        <label for="qpay-amount" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Montant (DA)') }} *</label>
                        <input
                            id="qpay-amount"
                            name="amount"
                            type="number"
                            min="1"
                            max="100000000"
                            step="1"
                            value=""
                            required
                            class="w-full min-h-[50px] rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 text-lg font-black text-emerald-800 focus:bg-white focus:border-[#006A41] outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label for="qpay-notes" class="mb-1 block text-xs font-extrabold uppercase text-zinc-500">{{ __('Note (Optionnel)') }}</label>
                    <input
                        id="qpay-notes"
                        name="notes"
                        type="text"
                        maxlength="500"
                        placeholder="{{ __('Ex: Pack mensuel, avance...') }}"
                        class="w-full min-h-[44px] rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 text-sm font-semibold text-zinc-800 focus:bg-white focus:border-[#006A41] outline-none"
                    >
                </div>

                <div class="flex flex-col gap-2 pt-3 border-t border-zinc-100">
                    <div class="flex flex-col gap-1.5">
                        <button type="submit" id="qpay-submit-btn" class="att-fast-btn inline-flex min-h-[48px] w-full items-center justify-center gap-1.5 rounded-xl bg-[#006A41] px-5 text-base font-extrabold text-white hover:bg-[#034C3C] shadow-sm cursor-pointer">
                            <span>✓</span>
                            <span>{{ __('Enregistrer') }}</span>
                        </button>
                        <button type="button" id="qpay-print-btn" onclick="printQuickPayReceipt()" class="att-fast-btn inline-flex min-h-[48px] w-full items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-zinc-300 bg-zinc-50 px-5 text-base font-extrabold text-zinc-500 hover:bg-zinc-100 cursor-pointer">
                            <span>🖨️</span>
                            <span>{{ __('Imprimer reçu') }}</span>
                        </button>
                    </div>
                    <button type="button" onclick="closeQuickPayModal()" class="att-fast-btn min-h-[44px] w-full rounded-xl border border-zinc-200 px-5 text-sm font-extrabold text-zinc-600 hover:bg-zinc-50 cursor-pointer">{{ __('Fermer') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const ATTENDANCE_CONFIG = {
            csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            isRtl: @json($isRtl),
            routes: {
                index: @json(route('admin.attendance')),
                data: @json(route('admin.attendance.data')),
                movableDates: @json(route('admin.attendance.movable-dates')),
                toggle: @json(route('admin.attendance.toggle')),
                extra: @json(route('admin.attendance.exceptions.extra')),
                move: @json(route('admin.attendance.exceptions.move')),
                cancel: @json(route('admin.attendance.exceptions.cancel')),
                destroyException: @json(route('admin.attendance.exceptions.destroy', ['exception' => '__ID__'])),
                enrollmentStatus: @json(route('admin.groups.students.status', ['group' => '__GROUP__', 'student' => '__STUDENT__'])),
                storePayment: @json(route('admin.payments.store')),
            },
            i18n: {
                saved: @json(__('Enregistré ✓')),
                today: @json(__("Aujourd'hui")),
                pastDate: @json(__('Passée')),
                futureDate: @json(__('Future')),
                noGroupToday: @json(__('Aucun groupe prévu ce jour.')),
                noGroupsAll: @json(__('Aucun groupe disponible.')),
                selectGroupTitle: @json(__('Sélectionnez un groupe')),
                selectGroupShort: @json(__('Touchez un groupe ci-dessus pour démarrer l\'appel.')),
                dailyTab: @json(__('Appel du jour')),
                monthlyTab: @json(__('Tableau mensuel')),
                extraBadge: @json(__('Séance ajoutée')),
                movedInBadge: @json(__('Déplacée du')),
                movedOutBadge: @json(__('Déplacée au')),
                cancelledBadge: @json(__('Annulée')),
                cancelSessionBtn: @json(__('Annuler')),
                moveSessionBtn: @json(__('Déplacer')),
                deleteExceptionBtn: @json(__('Supprimer')),
                restoreSessionBtn: @json(__('Rétablir')),
                addSessionThisDay: @json(__('Ajouter une séance ce jour')),
                addSessionBtn: @json(__('Ajouter une séance')),
                closeGroupBtn: @json(__('Fermer')),
                payBtn: @json(__('PAYER')),
                noClassThisDayTitle: @json(__('Pas de séance ce jour')),
                futureSessionShort: @json(__('Séance à venir')),
                studentCol: @json(__('Nom & Prénom')),
                creditCol: @json(__('Solde')),
                statusCol: @json(__('Présence')),
                actionCol: @json(__('Action')),
                present: @json(__('Présent')),
                absent: @json(__('Absent')),
                presentsLabel: @json(__('Présents')),
                absentsLabel: @json(__('Absents')),
                unmarkedLabel: @json(__('Non pointés')),
                totalLabel: @json(__('Total')),
                noStudents: @json(__('Aucun élève inscrit dans ce groupe.')),
                noActiveStudents: @json(__('Aucun élève actif dans ce groupe.')),
                noScheduleYet: @json(__('Aucune séance sur cette période.')),
                prevMonth: @json(__('Préc.')),
                nextMonth: @json(__('Suiv.')),
                legendEmpty: @json(__('Vide')),
                legendPaid: @json(__('Payé')),
                legendUnpaid: @json(__('Non payé')),
                legendAbsent: @json(__('Absent')),
                legendCancelled: @json(__('Annulée / Déplacée')),
                legendExtra: @json(__('Ajoutée / Déplacée')),
                stoppedBadge: @json(__('Arrêté')),
                stoppedShort: @json(__('arrêté(s)')),
                stoppedStudentsTitle: @json(__('Élèves arrêtés')),
                stoppedSince: @json(__('Arrêté le')),
                stopBtn: @json(__('Arrêter')),
                reactivateBtn: @json(__('Réactiver')),
                hideStoppedBtn: @json(__('Masquer les arrêtés')),
                showStoppedBtn: @json(__('Afficher les arrêtés')),
                confirmStopTitle: @json(__('Marquer cet élève comme arrêté ?')),
                confirmStopDesc: @json(__('L\'élève sera masqué de l\'appel quotidien de ce groupe mais son historique de présences et ses paiements seront conservés intégralement. Cette action est réversible à tout moment.')),
                confirmReactivateTitle: @json(__('Réactiver cet élève dans ce groupe ?')),
                confirmReactivateDesc: @json(__('L\'élève réapparaîtra dans la liste active de l\'appel quotidien pour ce groupe.')),
                confirmCancel: @json(__('Annuler ponctuellement cette séance ? Aucune absence ne sera comptée et l\'emploi du temps habituel restera inchangé.')),
                confirmDeleteException: @json(__('Supprimer cette exception ?')),
                sessionsShort: @json(__('séance(s)')),
                renewalRequired: @json(__('0 séance')),
                dueAmount: @json(__('Reste')),
                advanceAmount: @json(__('Avance')),
                pickOriginalDate: @json(__('Choisir une séance habituelle...')),
                noMovableDates: @json(__('Aucune séance régulière proche (saisissez la date).')),
                connectionError: @json(__('Erreur de connexion. Veuillez réessayer.')),
                alreadyMarkedWarning: @json(__('déjà pointé(s)')),
                numberCol: @json(__('N°')),
                paymentSaved: @json(__('Paiement enregistré avec succès ✓')),
                paymentSavedPromptPrint: @json(__('✓ Paiement enregistré ! Cliquez sur « Imprimer reçu » si besoin ou fermez.')),
                saveBeforePrint: @json(__('Veuillez d\'abord cliquer sur « Enregistrer » avant d\'imprimer le reçu.')),
                invalidAmount: @json(__('Veuillez saisir un montant supérieur à 0 DA avant d\'enregistrer.')),
            },
        };

        const state = {
            payload: @json($initialPayload),
            activeTab: @json($initialPayload['selected_group'] ? $initialPayload['selected_group']['default_view'] : 'daily'),
            endMonth: @json($initialPayload['selected_group']['grid']['end_month'] ?? null),
            searchQuery: '',
            modalTab: 'extra',
            groupsHidden: true,
            dayGroupsCollapsed: @json($initialPayload['selected_class_id'] !== null),
            stoppedDrawerOpen: false,
            hideStoppedInGrid: false,
            pendingStatusAction: null,
            quickPayMode: 'sessions',
            quickPayUnitPrice: 0,
            quickPayLastTicketUrl: '',
            quickPayDirty: true,
            movableDatesCache: {},
        };

        // Per-student/date anti-double-click lock (never blocks tapping other rows!)
        const inFlightKeys = new Set();
        let activeFetchController = null;
        let toastTimer = null;

        function esc(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function showToast(message, isError = false) {
            const toast = document.getElementById('attendance-toast');
            const box = document.getElementById('attendance-toast-box');
            const msgEl = document.getElementById('attendance-toast-msg');
            if (!toast || !box || !msgEl) return;

            msgEl.textContent = message || ATTENDANCE_CONFIG.i18n.saved;
            box.className = isError
                ? 'flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-white shadow-xl border border-red-400 font-extrabold text-sm'
                : 'flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-white shadow-xl border border-emerald-500 font-extrabold text-sm';

            toast.classList.remove('hidden');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => toast.classList.add('hidden'), isError ? 3400 : 1500);
        }

        function setLoading(flag) {
            const el = document.getElementById('header-loading-indicator');
            if (!el) return;
            el.classList.toggle('hidden', !flag);
            el.classList.toggle('inline-flex', flag);
        }

        function initAllGroupsColumnState() {
            // Panneau "Tous les groupes" toujours fermé par défaut au chargement pour maximiser la largeur tactile
            state.groupsHidden = true;
            applyAllGroupsColumnState();
            applyDayGroupsCollapsedState();
        }

        function applyAllGroupsColumnState() {
            const grid = document.getElementById('att-workstation-grid');
            const btn = document.getElementById('btn-toggle-all-groups');
            if (grid) grid.classList.toggle('att-groups-hidden', state.groupsHidden);
            if (btn) {
                btn.classList.toggle('border-[#006A41]', !state.groupsHidden);
                btn.classList.toggle('bg-emerald-50', !state.groupsHidden);
                btn.classList.toggle('text-[#006A41]', !state.groupsHidden);
            }
        }

        function toggleAllGroupsColumn(forceHide = null) {
            state.groupsHidden = forceHide !== null ? Boolean(forceHide) : !state.groupsHidden;
            applyAllGroupsColumnState();
        }

        function applyDayGroupsCollapsedState() {
            const body = document.getElementById('day-groups-body');
            const chevron = document.getElementById('day-groups-chevron');
            const btn = document.getElementById('btn-toggle-day-groups');
            if (body) body.classList.toggle('hidden', state.dayGroupsCollapsed);
            if (chevron) chevron.classList.toggle('rotate-180', !state.dayGroupsCollapsed);
            if (btn) btn.setAttribute('aria-expanded', state.dayGroupsCollapsed ? 'false' : 'true');
        }

        function toggleDayGroupsCollapsed(forceState = null) {
            state.dayGroupsCollapsed = forceState !== null ? Boolean(forceState) : !state.dayGroupsCollapsed;
            applyDayGroupsCollapsedState();
        }

        function closeSelectedGroup() {
            if (activeFetchController) activeFetchController.abort();
            state.payload.selected_class_id = null;
            state.payload.selected_group = null;
            state.endMonth = null;
            state.dayGroupsCollapsed = false;
            syncBrowserUrl();
            applyDayGroupsCollapsedState();
            renderAllGroupsSidebar();
            renderDayGroups();
            renderSelectedGroupPanel();
        }

        function syncBrowserUrl() {
            const params = new URLSearchParams();
            if (state.payload.date) params.set('date', state.payload.date);
            if (state.payload.selected_class_id) params.set('group', String(state.payload.selected_class_id));
            if (state.endMonth && state.endMonth !== state.payload.date.slice(0, 7)) {
                params.set('end_month', state.endMonth);
            }
            const nextUrl = ATTENDANCE_CONFIG.routes.index + (params.toString() ? '?' + params.toString() : '');
            window.history.replaceState({}, '', nextUrl);
        }

        async function fetchPageData({ date, groupId, endMonth, keepTab = false }) {
            if (activeFetchController) activeFetchController.abort();
            activeFetchController = new AbortController();

            setLoading(true);
            try {
                const params = new URLSearchParams();
                params.set('date', date ?? state.payload.date);
                if (groupId !== undefined && groupId !== null && groupId !== '') {
                    params.set('group', String(groupId));
                }
                if (endMonth) params.set('end_month', endMonth);

                const res = await fetch(`${ATTENDANCE_CONFIG.routes.data}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: activeFetchController.signal,
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const payload = await res.json();
                applyNewPayload(payload, keepTab);
            } catch (err) {
                if (err.name === 'AbortError') return;
                console.error(err);
                showToast(ATTENDANCE_CONFIG.i18n.connectionError, true);
            } finally {
                setLoading(false);
            }
        }

        function applyNewPayload(payload, keepTab = false) {
            state.payload = payload;
            state.endMonth = payload.selected_group?.grid?.end_month ?? null;
            if (!keepTab) {
                state.activeTab = payload.selected_group ? payload.selected_group.default_view : 'daily';
            }
            if (payload.selected_group?.id && payload.selected_group?.movable_dates) {
                state.movableDatesCache[`${payload.selected_group.id}|${payload.date}`] = payload.selected_group.movable_dates;
            }
            syncBrowserUrl();
            applyDayGroupsCollapsedState();
            renderAll();
        }

        function renderAll() {
            renderDateBar();
            renderAllGroupsSidebar();
            renderDayGroups();
            renderSelectedGroupPanel();
            populateModalSelects();
        }

        function renderDateBar() {
            const p = state.payload;
            const input = document.getElementById('global-date-input');
            if (input && input.value !== p.date) input.value = p.date;

            const labelEl = document.getElementById('global-date-label');
            if (labelEl) labelEl.textContent = p.date_formatted;

            const badgeEl = document.getElementById('global-date-badge');
            if (badgeEl) {
                if (p.is_today) {
                    badgeEl.textContent = ATTENDANCE_CONFIG.i18n.today;
                    badgeEl.className = 'inline-flex items-center rounded-lg bg-emerald-100 border border-emerald-400 px-2.5 py-1 text-xs font-black uppercase tracking-wide text-emerald-900';
                } else if (p.is_future) {
                    badgeEl.textContent = ATTENDANCE_CONFIG.i18n.futureDate;
                    badgeEl.className = 'inline-flex items-center rounded-lg bg-blue-100 border border-blue-300 px-2.5 py-1 text-xs font-black uppercase tracking-wide text-blue-900';
                } else {
                    badgeEl.textContent = ATTENDANCE_CONFIG.i18n.pastDate;
                    badgeEl.className = 'inline-flex items-center rounded-lg bg-amber-100 border border-amber-300 px-2.5 py-1 text-xs font-black uppercase tracking-wide text-amber-900';
                }
            }

            const todayBtn = document.getElementById('btn-date-today');
            if (todayBtn) {
                todayBtn.classList.toggle('hidden', p.is_today);
            }

            const shortPill = document.getElementById('day-date-short-pill');
            if (shortPill) shortPill.textContent = p.date_short;
        }

        function renderAllGroupsSidebar() {
            const list = document.getElementById('all-groups-list');
            const btnCount = document.getElementById('all-groups-btn-count');
            if (!list) return;

            const all = state.payload.all_groups || [];
            if (btnCount) btnCount.textContent = all.length;

            const q = state.searchQuery.trim().toLowerCase();
            const groups = all.filter(g => !q
                || (g.display_name || '').toLowerCase().includes(q)
                || (g.schedule_summary || '').toLowerCase().includes(q));

            if (groups.length === 0) {
                list.innerHTML = `<p class="py-5 text-center text-xs font-bold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.noGroupsAll)}</p>`;
                return;
            }

            list.innerHTML = groups.map(g => {
                const isSelected = Number(state.payload.selected_class_id) === Number(g.id);
                const dot = g.has_session_today
                    ? '<span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-400"></span>'
                    : (g.has_inactive_exception_today
                        ? '<span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-400"></span>'
                        : '<span class="h-2 w-2 shrink-0 rounded-full bg-zinc-300"></span>');

                return `
                    <button
                        type="button"
                        onclick="selectGroup(${g.id}, true)"
                        class="att-fast-btn w-full min-h-[48px] text-start rounded-xl px-3 py-2 cursor-pointer border-2 ${isSelected
                            ? 'bg-[#006A41] text-white border-[#006A41] shadow-xs'
                            : 'bg-zinc-50 hover:bg-zinc-100 text-zinc-900 border-transparent'}"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-sm font-extrabold leading-snug break-words">${esc(g.display_name)}</span>
                            <span class="mt-1">${dot}</span>
                        </div>
                        <p class="mt-0.5 text-xs font-semibold ${isSelected ? 'text-emerald-100' : 'text-zinc-500'}">
                            ${esc(g.students_count_label)}${(g.stopped_students_count || 0) > 0 ? ` • ${g.stopped_students_count} ${esc(ATTENDANCE_CONFIG.i18n.stoppedShort)}` : ''}
                        </p>
                    </button>
                `;
            }).join('');
        }

        function renderDayGroups() {
            const container = document.getElementById('day-active-groups');
            const inactiveContainer = document.getElementById('day-inactive-exceptions');
            const countEl = document.getElementById('day-groups-count');
            if (!container) return;

            const active = state.payload.active_groups || [];
            const inactive = state.payload.inactive_exceptions || [];
            if (countEl) countEl.textContent = active.length;

            if (active.length === 0) {
                container.innerHTML = `
                    <div class="sm:col-span-2 xl:col-span-3 rounded-xl border-2 border-dashed border-zinc-200 bg-zinc-50/70 px-4 py-4 text-center">
                        <p class="text-base font-extrabold text-zinc-500">${esc(ATTENDANCE_CONFIG.i18n.noGroupToday)}</p>
                    </div>
                `;
            } else {
                container.innerHTML = active.map(g => {
                    const isSelected = Number(state.payload.selected_class_id) === Number(g.id);
                    const s = g.session;
                    const timeLabel = s.start_time ? `${s.start_time}${s.end_time ? '-' + s.end_time : ''}` : '';

                    let tag = '';
                    if (s.status === 'extra') {
                        tag = `<span class="inline-flex rounded-md bg-sky-100 px-2 py-0.5 text-xs font-extrabold text-sky-900">★ ${esc(ATTENDANCE_CONFIG.i18n.extraBadge)}</span>`;
                    } else if (s.status === 'moved_in') {
                        tag = `<span class="inline-flex rounded-md bg-violet-100 px-2 py-0.5 text-xs font-extrabold text-violet-900">⇄ ${esc(ATTENDANCE_CONFIG.i18n.movedInBadge)} ${esc(s.original_date_short || '')}</span>`;
                    }

                    const counterBadge = !s.is_future
                        ? `<span data-card-counter="${g.id}" class="inline-flex items-center rounded-lg px-2.5 py-1 text-sm font-black ${g.present_count > 0 ? 'bg-emerald-100 text-emerald-900' : 'bg-zinc-100 text-zinc-600'}">${g.present_count}/${g.students_count}</span>`
                        : `<span class="inline-flex items-center rounded-lg bg-zinc-100 px-2.5 py-1 text-xs font-extrabold text-zinc-600">${esc(g.students_count_label)}</span>`;

                    return `
                        <button
                            type="button"
                            onclick="selectGroup(${g.id})"
                            class="att-fast-btn text-start rounded-xl border-2 p-3.5 min-h-[64px] cursor-pointer flex flex-col justify-between gap-2 ${isSelected
                                ? 'border-[#006A41] bg-emerald-50 ring-2 ring-[#006A41]/25 shadow-xs'
                                : 'border-zinc-200 bg-white hover:border-emerald-400 hover:bg-emerald-50/30'}"
                        >
                            <div class="flex items-start justify-between gap-2 w-full">
                                <span class="text-base font-black text-zinc-900 leading-snug">${esc(g.display_name)}</span>
                                ${counterBadge}
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold text-zinc-600">
                                ${timeLabel ? `<span>⏱ ${esc(timeLabel)}</span>` : ''}
                                ${s.room_name ? `<span>• ${esc(s.room_name)}</span>` : ''}
                                ${tag}
                            </div>
                        </button>
                    `;
                }).join('');
            }

            if (inactiveContainer) {
                if (inactive.length === 0) {
                    inactiveContainer.classList.add('hidden');
                    inactiveContainer.innerHTML = '';
                } else {
                    inactiveContainer.classList.remove('hidden');
                    inactiveContainer.innerHTML = inactive.map(g => {
                        const s = g.session;
                        const statusText = s.status === 'moved_out'
                            ? `${ATTENDANCE_CONFIG.i18n.movedOutBadge} ${s.target_date_short || ''}`
                            : ATTENDANCE_CONFIG.i18n.cancelledBadge;

                        return `
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-sm">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" onclick="selectGroup(${g.id})" class="font-extrabold text-zinc-900 hover:underline cursor-pointer">${esc(g.display_name)}</button>
                                    <span class="rounded-md bg-amber-200 px-2 py-0.5 text-xs font-black text-amber-950">${esc(statusText)}</span>
                                </div>
                                ${s.exception_id ? `
                                    <button type="button" onclick="deleteException(${s.exception_id}, this)" class="att-fast-btn min-h-[40px] rounded-lg border border-amber-400 bg-white px-3 text-xs font-extrabold text-amber-950 hover:bg-amber-100 cursor-pointer">
                                        ↺ ${esc(ATTENDANCE_CONFIG.i18n.restoreSessionBtn)}
                                    </button>
                                ` : ''}
                            </div>
                        `;
                    }).join('');
                }
            }
        }

        function renderSelectedGroupPanel() {
            const panel = document.getElementById('selected-group-panel');
            if (!panel) return;

            const group = state.payload.selected_group;
            if (!group) {
                panel.innerHTML = `
                    <div class="py-8 text-center">
                        <h3 class="text-lg font-black text-zinc-700">${esc(ATTENDANCE_CONFIG.i18n.selectGroupTitle)}</h3>
                        <p class="mt-1 text-sm font-semibold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.selectGroupShort)}</p>
                    </div>
                `;
                return;
            }

            const s = group.session;
            let actionsHtml = '';

            if (s.status === 'regular') {
                actionsHtml = `
                    <button type="button" onclick="openSessionModal('move', ${group.id}, '${esc(s.date)}')" class="att-fast-btn inline-flex min-h-[46px] items-center gap-1.5 rounded-xl border-2 border-zinc-200 bg-white px-3.5 text-sm font-extrabold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
                        ⇄ ${esc(ATTENDANCE_CONFIG.i18n.moveSessionBtn)}
                    </button>
                    <button type="button" onclick="cancelRegularSession(${group.id}, '${esc(s.date)}', this)" class="att-fast-btn inline-flex min-h-[46px] items-center gap-1.5 rounded-xl border-2 border-red-200 bg-red-50 px-3.5 text-sm font-extrabold text-red-700 hover:bg-red-100 cursor-pointer">
                        ✕ ${esc(ATTENDANCE_CONFIG.i18n.cancelSessionBtn)}
                    </button>
                `;
            } else if ((s.status === 'extra' || s.status === 'moved_in') && s.exception_id) {
                const badge = s.status === 'extra'
                    ? `<span class="inline-flex min-h-[46px] items-center rounded-xl bg-sky-100 border border-sky-300 px-3 text-xs font-black text-sky-900">★ ${esc(ATTENDANCE_CONFIG.i18n.extraBadge)}</span>`
                    : `<span class="inline-flex min-h-[46px] items-center rounded-xl bg-violet-100 border border-violet-300 px-3 text-xs font-black text-violet-900">⇄ ${esc(ATTENDANCE_CONFIG.i18n.movedInBadge)} ${esc(s.original_date_short || '')}</span>`;
                actionsHtml = `${badge}
                    <button type="button" onclick="deleteException(${s.exception_id}, this)" class="att-fast-btn inline-flex min-h-[46px] items-center gap-1.5 rounded-xl border-2 border-red-200 bg-red-50 px-3.5 text-sm font-extrabold text-red-700 hover:bg-red-100 cursor-pointer">
                        🗑 ${esc(ATTENDANCE_CONFIG.i18n.deleteExceptionBtn)}
                    </button>
                `;
            } else if ((s.status === 'cancelled' || s.status === 'moved_out') && s.exception_id) {
                const label = s.status === 'moved_out'
                    ? `${ATTENDANCE_CONFIG.i18n.movedOutBadge} ${s.target_date_short || ''}`
                    : ATTENDANCE_CONFIG.i18n.cancelledBadge;
                actionsHtml = `
                    <span class="inline-flex min-h-[46px] items-center rounded-xl bg-amber-100 border border-amber-300 px-3 text-xs font-black text-amber-950">⚠ ${esc(label)}</span>
                    <button type="button" onclick="deleteException(${s.exception_id}, this)" class="att-fast-btn inline-flex min-h-[46px] items-center gap-1.5 rounded-xl border-2 border-amber-400 bg-amber-50 px-3.5 text-sm font-extrabold text-amber-950 hover:bg-amber-100 cursor-pointer">
                        ↺ ${esc(ATTENDANCE_CONFIG.i18n.restoreSessionBtn)}
                    </button>
                `;
            } else if (s.status === 'none') {
                actionsHtml = `
                    <button type="button" onclick="openSessionModal('extra', ${group.id}, '${esc(state.payload.date)}')" class="att-fast-btn inline-flex min-h-[46px] items-center gap-1.5 rounded-xl border-2 border-emerald-400 bg-emerald-50 px-3.5 text-sm font-extrabold text-[#006A41] hover:bg-emerald-100 cursor-pointer">
                        + ${esc(ATTENDANCE_CONFIG.i18n.addSessionThisDay)}
                    </button>
                `;
            }

            // Real-time high-visibility 3-state KPI counters (Présents / Absents / Non pointés / Total)
            const unmarkedCount = Number(group.unmarked_count ?? Math.max(0, (group.students_count || 0) - (group.present_count || 0) - (group.absent_count || 0)));
            const kpisHtml = `
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <div class="flex items-center gap-1.5 rounded-xl bg-emerald-50 border-2 border-emerald-300 px-3 py-1.5">
                        <span class="text-xs font-extrabold uppercase text-emerald-800">${esc(ATTENDANCE_CONFIG.i18n.presentsLabel)}</span>
                        <span id="kpi-present-count" class="text-xl font-black text-emerald-900 leading-none">${group.present_count}</span>
                    </div>
                    <div class="flex items-center gap-1.5 rounded-xl bg-rose-50 border-2 border-rose-200 px-3 py-1.5">
                        <span class="text-xs font-extrabold uppercase text-rose-700">${esc(ATTENDANCE_CONFIG.i18n.absentsLabel)}</span>
                        <span id="kpi-absent-count" class="text-xl font-black text-rose-800 leading-none">${group.absent_count}</span>
                    </div>
                    <div class="flex items-center gap-1.5 rounded-xl bg-white border-2 border-zinc-300 px-3 py-1.5">
                        <span class="text-xs font-extrabold uppercase text-zinc-600">${esc(ATTENDANCE_CONFIG.i18n.unmarkedLabel)}</span>
                        <span id="kpi-unmarked-count" class="text-xl font-black text-zinc-800 leading-none">${unmarkedCount}</span>
                    </div>
                    <div class="flex items-center gap-1.5 rounded-xl bg-zinc-100 border-2 border-zinc-200 px-3 py-1.5">
                        <span class="text-xs font-extrabold uppercase text-zinc-600">${esc(ATTENDANCE_CONFIG.i18n.totalLabel)}</span>
                        <span id="kpi-total-count" class="text-xl font-black text-zinc-900 leading-none">${group.students_count}</span>
                    </div>
                </div>
            `;

            const contentHtml = state.activeTab === 'monthly'
                ? buildMonthlyRegisterHtml(group)
                : buildDailyCallHtml(group);

            panel.innerHTML = `
                <!-- Active Group Header (Professor First + Explicit Close Button + Real-Time Counters + Quick Actions) -->
                <div class="flex flex-col gap-3 border-b-2 border-zinc-100 pb-3.5 mb-3.5">
                    <div class="flex flex-col gap-2.5 xl:flex-row xl:items-center xl:justify-between">
                        <div class="flex items-start justify-between gap-3 min-w-0 flex-1">
                            <div class="min-w-0">
                                <h2 class="text-xl sm:text-2xl font-black text-zinc-900 leading-tight break-words">${esc(group.display_name)}</h2>
                                <p class="mt-0.5 text-sm font-bold text-zinc-500">🗓 ${esc(group.schedule_summary)}</p>
                            </div>
                            <button
                                type="button"
                                onclick="closeSelectedGroup()"
                                class="att-fast-btn inline-flex min-h-[44px] shrink-0 items-center gap-1.5 rounded-xl border-2 border-zinc-200 bg-zinc-50 px-3.5 text-sm font-extrabold text-zinc-700 hover:bg-red-50 hover:border-red-200 hover:text-red-700 cursor-pointer"
                                title="${esc(ATTENDANCE_CONFIG.i18n.closeGroupBtn)}"
                                aria-label="${esc(ATTENDANCE_CONFIG.i18n.closeGroupBtn)}"
                            >
                                <span class="text-lg leading-none">×</span>
                                <span>${esc(ATTENDANCE_CONFIG.i18n.closeGroupBtn)}</span>
                            </button>
                        </div>
                        ${kpisHtml}
                    </div>

                    ${actionsHtml ? `<div class="flex flex-wrap items-center gap-2">${actionsHtml}</div>` : ''}
                </div>

                <!-- 2 HUGE Tactile Mode Tabs: Appel du jour | Tableau mensuel -->
                <div class="mb-4 grid grid-cols-2 gap-2.5 rounded-2xl bg-zinc-100 p-1.5 border border-zinc-200">
                    <button
                        type="button"
                        onclick="switchPanelTab('daily')"
                        class="att-fast-btn inline-flex min-h-[54px] items-center justify-center gap-2.5 rounded-xl px-4 text-base sm:text-lg font-black cursor-pointer ${state.activeTab === 'daily'
                            ? 'bg-[#006A41] text-white shadow-md'
                            : 'bg-white text-zinc-800 border border-zinc-200 hover:bg-zinc-50'}"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>${esc(ATTENDANCE_CONFIG.i18n.dailyTab)}</span>
                    </button>
                    <button
                        type="button"
                        onclick="switchPanelTab('monthly')"
                        class="att-fast-btn inline-flex min-h-[54px] items-center justify-center gap-2.5 rounded-xl px-4 text-base sm:text-lg font-black cursor-pointer ${state.activeTab === 'monthly'
                            ? 'bg-[#006A41] text-white shadow-md'
                            : 'bg-white text-zinc-800 border border-zinc-200 hover:bg-zinc-50'}"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>${esc(ATTENDANCE_CONFIG.i18n.monthlyTab)}</span>
                    </button>
                </div>

                ${contentHtml}
            `;
        }

        function formatStudentCreditBadge(student) {
            const left = Number(student.sessions_left || 0);
            const fin = student.financials || {};
            let leftBadge = '';

            if (left <= 0) {
                leftBadge = `<span class="inline-flex items-center rounded-lg bg-red-100 border border-red-300 px-2.5 py-1 text-xs font-black text-red-800">${esc(ATTENDANCE_CONFIG.i18n.renewalRequired)}</span>`;
            } else if (left <= 2) {
                leftBadge = `<span class="inline-flex items-center rounded-lg bg-amber-100 border border-amber-300 px-2.5 py-1 text-xs font-black text-amber-900">${left} ${esc(ATTENDANCE_CONFIG.i18n.sessionsShort)}</span>`;
            } else {
                leftBadge = `<span class="inline-flex items-center rounded-lg bg-emerald-100 border border-emerald-300 px-2.5 py-1 text-xs font-black text-emerald-900">${left} ${esc(ATTENDANCE_CONFIG.i18n.sessionsShort)}</span>`;
            }

            let moneyHint = '';
            if ((fin.remaining_due_amount || 0) > 0) {
                moneyHint = `<span class="text-xs font-extrabold text-orange-700">${esc(ATTENDANCE_CONFIG.i18n.dueAmount)} ${Number(fin.remaining_due_amount).toLocaleString()} DA</span>`;
            } else if ((fin.advance_amount || 0) > 0) {
                moneyHint = `<span class="inline-flex flex-col items-start gap-0.5 leading-tight"><span class="inline-flex rounded-full border border-purple-200 bg-purple-100 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-purple-800">${esc(ATTENDANCE_CONFIG.i18n.advanceAmount)}</span><span class="text-xs font-extrabold text-purple-700">+${Number(fin.advance_amount).toLocaleString()} DA</span></span>`;
            }

            return `<div class="flex flex-wrap items-center gap-1.5">${leftBadge}${moneyHint}</div>`;
        }

        function buildStoppedDrawerHtml(group) {
            const stopped = group.stopped_students || [];
            if (stopped.length === 0) return '';

            const itemsHtml = stopped.map(st => `
                <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-amber-200 bg-white px-3.5 py-2.5">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-base font-bold text-zinc-700">${esc(st.name)}</span>
                            <span class="inline-flex items-center rounded-md bg-amber-100 border border-amber-300 px-2 py-0.5 text-xs font-extrabold text-amber-900">${esc(ATTENDANCE_CONFIG.i18n.stoppedBadge)}</span>
                            ${st.stopped_at ? `<span class="text-xs font-semibold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.stoppedSince)} ${esc(st.stopped_at)}</span>` : ''}
                        </div>
                        <div class="mt-1">${formatStudentCreditBadge(st)}</div>
                    </div>
                    <button
                        type="button"
                        onclick="openEnrollmentStatusModal(${group.id}, ${st.id}, 'active')"
                        class="att-fast-btn inline-flex min-h-[44px] items-center justify-center rounded-xl border-2 border-emerald-300 bg-emerald-50 px-4 text-sm font-extrabold text-emerald-900 hover:bg-emerald-100 cursor-pointer shrink-0"
                    >
                        ↺ ${esc(ATTENDANCE_CONFIG.i18n.reactivateBtn)}
                    </button>
                </div>
            `).join('');

            return `
                <div class="mt-4 rounded-xl border-2 border-amber-200 bg-amber-50/60 overflow-hidden">
                    <button
                        type="button"
                        onclick="toggleStoppedDrawer()"
                        class="att-fast-btn flex w-full min-h-[48px] items-center justify-between gap-2 px-4 py-2.5 text-start cursor-pointer hover:bg-amber-100/60"
                    >
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                            <span class="text-sm sm:text-base font-black text-amber-950">${esc(ATTENDANCE_CONFIG.i18n.stoppedStudentsTitle)} (${stopped.length})</span>
                        </div>
                        <svg class="h-5 w-5 text-amber-900 transition-transform ${state.stoppedDrawerOpen ? 'rotate-180' : ''}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="${state.stoppedDrawerOpen ? 'block' : 'hidden'} border-t border-amber-200 p-3 space-y-2">
                        ${itemsHtml}
                    </div>
                </div>
            `;
        }

        function buildDailyCallHtml(group) {
            const s = group.session;
            const students = group.daily_students || [];
            const stopped = group.stopped_students || [];
            const stoppedDrawer = buildStoppedDrawerHtml(group);

            if (students.length === 0 && stopped.length === 0) {
                return `<div class="py-8 text-center text-base font-bold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.noStudents)}</div>`;
            }

            if (!s.is_active) {
                return `
                    <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-zinc-50 px-4 py-6 text-center space-y-3">
                        <p class="text-base font-black text-zinc-700">${esc(ATTENDANCE_CONFIG.i18n.noClassThisDayTitle)} (${esc(state.payload.date_short)})</p>
                        <div class="flex flex-wrap justify-center gap-2.5">
                            <button type="button" onclick="switchPanelTab('monthly')" class="att-fast-btn min-h-[48px] rounded-xl bg-[#006A41] px-5 text-base font-extrabold text-white hover:bg-[#034C3C] cursor-pointer">
                                ${esc(ATTENDANCE_CONFIG.i18n.monthlyTab)}
                            </button>
                            ${s.status === 'none' ? `
                                <button type="button" onclick="openSessionModal('extra', ${group.id}, '${esc(state.payload.date)}')" class="att-fast-btn min-h-[48px] rounded-xl border-2 border-emerald-400 bg-emerald-50 px-5 text-base font-extrabold text-[#006A41] hover:bg-emerald-100 cursor-pointer">
                                    + ${esc(ATTENDANCE_CONFIG.i18n.addSessionThisDay)}
                                </button>
                            ` : ''}
                        </div>
                    </div>
                    ${stoppedDrawer}
                `;
            }

            if (s.is_future) {
                return `
                    <div class="rounded-xl border-2 border-blue-200 bg-blue-50 px-4 py-5 text-center">
                        <p class="text-base font-extrabold text-blue-900">${esc(ATTENDANCE_CONFIG.i18n.futureSessionShort)} (${esc(state.payload.date_short)})</p>
                    </div>
                    ${stoppedDrawer}
                `;
            }

            if (students.length === 0) {
                return `<div class="py-6 text-center text-base font-bold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.noActiveStudents)}</div>${stoppedDrawer}`;
            }

            const rows = students.map((st, idx) => {
                const isPresent = st.attendance_status === 'present';
                const isAbsent = st.attendance_status === 'absent';
                const zebra = idx % 2 === 1 ? 'bg-zinc-50/70' : 'bg-white';

                return `
                    <tr class="border-b border-zinc-200/80 ${zebra}" data-daily-row="${st.id}">
                        <td class="px-3 py-3 text-sm font-black text-zinc-400 w-11">${esc(st.number)}</td>
                        <td class="px-3 py-3">
                            <span class="text-base sm:text-lg font-bold text-zinc-900 leading-snug">${esc(st.name)}</span>
                        </td>
                        <td class="px-3 py-3" id="daily-credit-${st.id}">
                            ${formatStudentCreditBadge(st)}
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <div class="inline-flex items-center gap-2 rounded-xl border-2 border-zinc-200 bg-zinc-100/80 p-1">
                                <button
                                    type="button"
                                    id="daily-btn-present-${st.id}"
                                    aria-pressed="${isPresent ? 'true' : 'false'}"
                                    onclick="handleDailyButtonClick(${group.id}, ${st.id}, '${esc(state.payload.date)}', 'present', this)"
                                    class="att-fast-btn min-h-[48px] min-w-[112px] rounded-lg px-4 text-base font-black cursor-pointer ${isPresent ? 'bg-[#006A41] text-white shadow-xs' : 'bg-white text-zinc-700 border border-zinc-200 hover:bg-emerald-50'}"
                                >
                                    + ${esc(ATTENDANCE_CONFIG.i18n.present)}
                                </button>
                                <button
                                    type="button"
                                    id="daily-btn-absent-${st.id}"
                                    aria-pressed="${isAbsent ? 'true' : 'false'}"
                                    onclick="handleDailyButtonClick(${group.id}, ${st.id}, '${esc(state.payload.date)}', 'absent', this)"
                                    class="att-fast-btn min-h-[48px] min-w-[104px] rounded-lg px-4 text-base font-black cursor-pointer ${isAbsent ? 'bg-red-600 text-white shadow-xs' : 'bg-white text-zinc-700 border border-zinc-200 hover:bg-red-50'}"
                                >
                                    − ${esc(ATTENDANCE_CONFIG.i18n.absent)}
                                </button>
                            </div>
                        </td>
                        <td class="px-2.5 py-2.5 text-end whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    onclick="openQuickPayModal(${group.id}, ${st.id})"
                                    class="att-fast-btn inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3.5 text-xs sm:text-sm font-black text-white shadow-xs hover:bg-blue-700 cursor-pointer"
                                    title="${esc(ATTENDANCE_CONFIG.i18n.payBtn)}"
                                >
                                    <span>💳</span>
                                    <span>${esc(ATTENDANCE_CONFIG.i18n.payBtn)}</span>
                                </button>
                                <button
                                    type="button"
                                    onclick="openEnrollmentStatusModal(${group.id}, ${st.id}, 'stopped')"
                                    class="att-fast-btn inline-flex min-h-[44px] items-center justify-center rounded-xl border border-amber-300 bg-amber-50/70 px-3 text-xs font-extrabold text-amber-900 hover:bg-amber-100 cursor-pointer"
                                    title="${esc(ATTENDANCE_CONFIG.i18n.stopBtn)}"
                                >
                                    ${esc(ATTENDANCE_CONFIG.i18n.stopBtn)}
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            return `
                <div class="overflow-x-auto rounded-xl border-2 border-zinc-200">
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-100 text-zinc-700 border-b-2 border-zinc-200">
                            <tr>
                                <th class="px-3 py-3 text-start text-xs font-black uppercase">${esc(ATTENDANCE_CONFIG.i18n.numberCol)}</th>
                                <th class="px-3 py-3 text-start text-xs font-black uppercase">${esc(ATTENDANCE_CONFIG.i18n.studentCol)}</th>
                                <th class="px-3 py-3 text-start text-xs font-black uppercase">${esc(ATTENDANCE_CONFIG.i18n.creditCol)}</th>
                                <th class="px-3 py-3 text-center text-xs font-black uppercase">${esc(ATTENDANCE_CONFIG.i18n.statusCol)}</th>
                                <th class="px-2.5 py-3 text-end text-xs font-black uppercase">${esc(ATTENDANCE_CONFIG.i18n.actionCol)}</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
                ${stoppedDrawer}
            `;
        }

        function cellClassAndTitle(cell, session) {
            switch (cell.cell_state) {
                case 'present_paid':
                    return { cls: 'att-cell-paid', title: `${ATTENDANCE_CONFIG.i18n.legendPaid} (${session.short_date})` };
                case 'present_unpaid':
                    return { cls: 'att-cell-unpaid', title: `${ATTENDANCE_CONFIG.i18n.legendUnpaid} (${session.short_date})` };
                case 'absent':
                    return { cls: 'att-cell-absent', title: `${ATTENDANCE_CONFIG.i18n.legendAbsent} (${session.short_date})` };
                case 'cancelled':
                case 'moved_out':
                    return {
                        cls: 'attendance-cell-hatched att-cell-inactive',
                        title: session.status === 'moved_out'
                            ? `${ATTENDANCE_CONFIG.i18n.movedOutBadge} ${session.target_date_short || ''}`
                            : ATTENDANCE_CONFIG.i18n.cancelledBadge,
                    };
                case 'future':
                    return { cls: 'att-cell-future', title: session.short_date };
                default:
                    return { cls: 'att-cell-empty', title: `${ATTENDANCE_CONFIG.i18n.legendEmpty} (${session.short_date})` };
            }
        }

        function buildMonthlyRegisterHtml(group) {
            const grid = group.grid;
            const months = (grid.months || []).filter(m => (m.columns || []).length > 0);
            const allStudents = grid.students || [];
            const stoppedCount = Number(grid.stopped_students_count ?? allStudents.filter(s => s.is_stopped).length);
            const students = state.hideStoppedInGrid ? allStudents.filter(s => !s.is_stopped) : allStudents;
            const dirAttr = ATTENDANCE_CONFIG.isRtl ? 'rtl' : 'ltr';

            const stoppedFilterBtn = stoppedCount > 0 ? `
                <button
                    type="button"
                    onclick="toggleStoppedInGrid()"
                    class="att-fast-btn min-h-[46px] rounded-xl border-2 px-3.5 text-sm font-extrabold cursor-pointer ${state.hideStoppedInGrid
                        ? 'border-amber-400 bg-amber-50 text-amber-950 hover:bg-amber-100'
                        : 'border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-100'}"
                >
                    ${state.hideStoppedInGrid
                        ? `${esc(ATTENDANCE_CONFIG.i18n.showStoppedBtn)} (${stoppedCount})`
                        : `${esc(ATTENDANCE_CONFIG.i18n.hideStoppedBtn)} (${stoppedCount})`}
                </button>
            ` : '';

            const extraForUnscheduledBtn = !grid.has_fixed_schedule ? `
                <button
                    type="button"
                    onclick="openSessionModal('extra', ${group.id}, '${esc(grid.end_month ? grid.end_month + '-29' : state.payload.date)}')"
                    class="att-fast-btn min-h-[46px] rounded-xl border-2 border-emerald-400 bg-emerald-50 px-3.5 text-sm font-extrabold text-[#006A41] hover:bg-emerald-100 cursor-pointer"
                >
                    + ${esc(ATTENDANCE_CONFIG.i18n.addSessionBtn)}
                </button>
            ` : '';

            const navHtml = `
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-2.5 text-xs sm:text-sm font-bold text-zinc-700">
                        <span class="inline-flex items-center gap-1.5"><span class="att-cell-empty inline-flex h-6 w-6 items-center justify-center rounded-md text-xs">&nbsp;</span>${esc(ATTENDANCE_CONFIG.i18n.legendEmpty)}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="att-cell-paid inline-flex h-6 w-6 items-center justify-center rounded-md text-sm font-black">+</span>${esc(ATTENDANCE_CONFIG.i18n.legendPaid)}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="att-cell-unpaid inline-flex h-6 w-6 items-center justify-center rounded-md text-sm font-black">+</span>${esc(ATTENDANCE_CONFIG.i18n.legendUnpaid)}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="att-cell-absent inline-flex h-6 w-6 items-center justify-center rounded-md text-sm font-black">-</span>${esc(ATTENDANCE_CONFIG.i18n.legendAbsent)}</span>
                        <span class="inline-flex items-center gap-1.5 text-zinc-500"><span class="attendance-cell-hatched att-cell-inactive inline-flex h-6 w-6 items-center justify-center rounded-md text-xs">—</span>${esc(ATTENDANCE_CONFIG.i18n.legendCancelled)}</span>
                        <span class="inline-flex items-center gap-1 text-sky-700"><span>★</span>${esc(ATTENDANCE_CONFIG.i18n.legendExtra)}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        ${extraForUnscheduledBtn}
                        ${stoppedFilterBtn}
                        <button type="button" onclick="shiftGridMonth('${esc(grid.prev_end_month)}')" class="att-fast-btn min-h-[46px] rounded-xl border-2 border-zinc-200 bg-white px-3.5 text-sm font-extrabold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
                            ${ATTENDANCE_CONFIG.isRtl ? '▶' : '◀'} ${esc(ATTENDANCE_CONFIG.i18n.prevMonth)}
                        </button>
                        <button type="button" onclick="shiftGridMonth('${esc(grid.next_end_month)}')" class="att-fast-btn min-h-[46px] rounded-xl border-2 border-zinc-200 bg-white px-3.5 text-sm font-extrabold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
                            ${esc(ATTENDANCE_CONFIG.i18n.nextMonth)} ${ATTENDANCE_CONFIG.isRtl ? '◀' : '▶'}
                        </button>
                    </div>
                </div>
            `;

            if (allStudents.length === 0) {
                return navHtml + `<div class="py-8 text-center text-base font-bold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.noStudents)}</div>`;
            }

            if (students.length === 0) {
                return navHtml + `<div class="py-8 text-center text-base font-bold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.noActiveStudents)}</div>`;
            }

            if (months.length === 0) {
                return navHtml + `<div class="py-8 text-center text-base font-bold text-zinc-400">${esc(ATTENDANCE_CONFIG.i18n.noScheduleYet)}</div>`;
            }

            const allColumns = [];
            const monthHeadersHtml = months.map((m, mIdx) => {
                m.columns.forEach(c => allColumns.push(c));
                const bg = mIdx % 2 === 0 ? 'bg-emerald-100/80 text-emerald-950' : 'bg-slate-200/80 text-slate-900';
                return `<th colspan="${m.columns.length}" class="border-b-2 border-r border-zinc-300 px-3 py-2.5 text-center text-sm font-black uppercase tracking-wide ${bg}">${esc(m.label)}</th>`;
            }).join('');

            const dateHeadersHtml = allColumns.map(col => {
                const isSelectedDate = col.date === state.payload.date;
                let marker = '';
                let tooltip = `${col.day_short} ${col.short_date}`;

                if (col.status === 'extra') {
                    marker = '<span class="text-sky-600 font-black ml-0.5">★</span>';
                    tooltip = `${ATTENDANCE_CONFIG.i18n.extraBadge} (${col.short_date})${col.note ? ' — ' + col.note : ''}`;
                } else if (col.status === 'moved_in') {
                    marker = '<span class="text-violet-700 font-black ml-0.5">⇄</span>';
                    tooltip = `${ATTENDANCE_CONFIG.i18n.movedInBadge} ${col.original_date_short || ''}${col.note ? ' — ' + col.note : ''}`;
                } else if (col.status === 'cancelled') {
                    marker = '<span class="text-red-600 font-black ml-0.5">✕</span>';
                    tooltip = `${ATTENDANCE_CONFIG.i18n.cancelledBadge}${col.note ? ' — ' + col.note : ''}`;
                } else if (col.status === 'moved_out') {
                    marker = '<span class="text-amber-700 font-black ml-0.5">↪</span>';
                    tooltip = `${ATTENDANCE_CONFIG.i18n.movedOutBadge} ${col.target_date_short || ''}${col.note ? ' — ' + col.note : ''}`;
                }

                const colBg = col.is_inactive_exception
                    ? 'bg-zinc-100 text-zinc-400 line-through'
                    : (isSelectedDate ? 'bg-emerald-200 text-emerald-950 ring-2 ring-inset ring-[#006A41]' : 'bg-zinc-50 text-zinc-800');

                return `
                    <th class="border-b-2 border-r border-zinc-200 px-1.5 py-2 text-center align-middle min-w-[3.75rem] ${colBg}" title="${esc(tooltip)}">
                        <div class="text-[11px] font-bold uppercase opacity-75 leading-none">${esc(col.day_short)}</div>
                        <div class="mt-0.5 text-sm font-black whitespace-nowrap">${esc(col.short_date)}${marker}</div>
                    </th>
                `;
            }).join('');

            const bodyRowsHtml = students.map((st, idx) => {
                const isStopped = Boolean(st.is_stopped);
                const rowBg = isStopped ? 'att-row-stopped' : (idx % 2 === 1 ? 'bg-zinc-50/70' : 'bg-white');
                const stickyBg = isStopped ? 'bg-zinc-100/90' : (idx % 2 === 1 ? 'bg-zinc-50' : 'bg-white');

                const cellsHtml = allColumns.map(col => {
                    const cell = st.cells[col.date] || { status: null, symbol: '', payment_state: 'none', clickable: false, cell_state: 'empty' };
                    const style = cellClassAndTitle(cell, col);
                    const isSelectedCol = col.date === state.payload.date;

                    return `
                        <td class="border-b border-r border-zinc-200/70 p-1.5 text-center align-middle ${isSelectedCol ? 'bg-emerald-50/60' : ''}">
                            <button
                                type="button"
                                data-grid-cell="${st.id}|${col.date}"
                                data-current-status="${esc(cell.status || '')}"
                                ${cell.clickable ? '' : 'disabled'}
                                title="${esc(style.title)}"
                                onclick="handleGridCellClick(${group.id}, ${st.id}, '${esc(col.date)}', this)"
                                class="attendance-cell-btn ${style.cls} ${cell.clickable ? 'cursor-pointer' : ''}"
                            >${esc(cell.symbol)}</button>
                        </td>
                    `;
                }).join('');

                const stoppedTag = isStopped
                    ? `<span class="ms-1.5 inline-flex items-center rounded-md border border-amber-300 bg-amber-100 px-1.5 py-0.5 text-[10px] font-black text-amber-900 align-middle">${esc(ATTENDANCE_CONFIG.i18n.stoppedBadge)}</span>`
                    : '';

                return `
                    <tr class="${rowBg}" data-grid-row="${st.id}">
                        <td class="sticky-col-num border-b border-r border-zinc-200 ${stickyBg} px-2 py-2.5 text-center text-sm font-black text-zinc-500">${esc(st.number)}</td>
                        <td class="sticky-col-name border-b border-r border-zinc-200 ${stickyBg} px-3 py-2.5 text-base font-bold ${isStopped ? 'text-zinc-500' : 'text-zinc-900'} whitespace-nowrap truncate" title="${esc(st.name)}${isStopped ? ' — ' + esc(ATTENDANCE_CONFIG.i18n.stoppedBadge) : ''}">${esc(st.name)}${stoppedTag}</td>
                        ${cellsHtml}
                    </tr>
                `;
            }).join('');

            return `
                ${navHtml}
                <div class="attendance-register-scroll rounded-xl border-2 border-zinc-200 bg-white" dir="${dirAttr}">
                    <table class="attendance-register-table w-max min-w-full text-sm">
                        <thead>
                            <tr>
                                <th rowspan="2" class="sticky-col-num border-b-2 border-r border-zinc-300 bg-zinc-100 px-2 py-2.5 text-center text-xs font-black uppercase text-zinc-700">${esc(ATTENDANCE_CONFIG.i18n.numberCol)}</th>
                                <th rowspan="2" class="sticky-col-name border-b-2 border-r border-zinc-300 bg-zinc-100 px-3 py-2.5 text-start text-xs font-black uppercase text-zinc-700">${esc(ATTENDANCE_CONFIG.i18n.studentCol)}</th>
                                ${monthHeadersHtml}
                            </tr>
                            <tr>
                                ${dateHeadersHtml}
                            </tr>
                        </thead>
                        <tbody>
                            ${bodyRowsHtml}
                        </tbody>
                    </table>
                </div>
            `;
        }

        function findSessionColumn(group, dateStr) {
            for (const m of (group?.grid?.months || [])) {
                const found = (m.columns || []).find(c => c.date === dateStr);
                if (found) return found;
            }
            return { date: dateStr, short_date: dateStr.slice(8, 10) + '/' + dateStr.slice(5, 7), status: 'regular' };
        }

        // In-place DOM patchers (zero full re-render, zero scroll reset!)
        function patchDailyRowDom(studentId, status, studentObj) {
            const btnP = document.getElementById(`daily-btn-present-${studentId}`);
            const btnA = document.getElementById(`daily-btn-absent-${studentId}`);
            if (btnP && btnA) {
                const isPresent = status === 'present';
                const isAbsent = status === 'absent';
                btnP.setAttribute('aria-pressed', isPresent ? 'true' : 'false');
                btnA.setAttribute('aria-pressed', isAbsent ? 'true' : 'false');
                btnP.className = `att-fast-btn min-h-[48px] min-w-[112px] rounded-lg px-4 text-base font-black cursor-pointer ${isPresent ? 'bg-[#006A41] text-white shadow-xs' : 'bg-white text-zinc-700 border border-zinc-200 hover:bg-emerald-50'}`;
                btnA.className = `att-fast-btn min-h-[48px] min-w-[104px] rounded-lg px-4 text-base font-black cursor-pointer ${isAbsent ? 'bg-red-600 text-white shadow-xs' : 'bg-white text-zinc-700 border border-zinc-200 hover:bg-red-50'}`;
            }

            if (studentObj) {
                const creditEl = document.getElementById(`daily-credit-${studentId}`);
                if (creditEl) creditEl.innerHTML = formatStudentCreditBadge(studentObj);
            }
        }

        function patchGridRowCellsDom(group, studentId, cellsMap) {
            if (!cellsMap) return;
            for (const [colDate, cell] of Object.entries(cellsMap)) {
                const el = document.querySelector(`[data-grid-cell="${studentId}|${colDate}"]`);
                if (!el) continue;
                const colSession = findSessionColumn(group, colDate);
                const style = cellClassAndTitle(cell, colSession);
                el.textContent = cell.symbol || '';
                el.dataset.currentStatus = cell.status || '';
                el.title = style.title;
                el.disabled = !cell.clickable;
                el.className = `attendance-cell-btn ${style.cls} ${cell.clickable ? 'cursor-pointer' : ''}`;
            }
        }

        function patchCountersDom(classId) {
            const group = state.payload.selected_group;
            if (!group || Number(group.id) !== Number(classId)) return;

            const daily = group.daily_students || [];
            const present = daily.filter(s => s.attendance_status === 'present').length;
            const absent = daily.filter(s => s.attendance_status === 'absent').length;
            const unmarked = Math.max(0, group.students_count - present - absent);

            group.present_count = present;
            group.absent_count = absent;
            group.unmarked_count = unmarked;

            const pEl = document.getElementById('kpi-present-count');
            const aEl = document.getElementById('kpi-absent-count');
            const uEl = document.getElementById('kpi-unmarked-count');
            if (pEl) pEl.textContent = present;
            if (aEl) aEl.textContent = absent;
            if (uEl) uEl.textContent = unmarked;

            const card = (state.payload.active_groups || []).find(g => Number(g.id) === Number(classId));
            if (card) {
                card.present_count = present;
                card.absent_count = absent;
                card.unmarked_count = unmarked;
                const badge = document.querySelector(`[data-card-counter="${classId}"]`);
                if (badge) {
                    badge.textContent = `${present}/${card.students_count}`;
                    badge.className = `inline-flex items-center rounded-lg px-2.5 py-1 text-sm font-black ${present > 0 ? 'bg-emerald-100 text-emerald-900' : 'bg-zinc-100 text-zinc-600'}`;
                }
            }
        }

        // Appel du jour : cliquer sur le bouton déjà actif remet proprement à Vide ('none') en 1 tap
        function handleDailyButtonClick(classId, studentId, date, clickedStatus, btnEl) {
            const group = state.payload.selected_group;
            const dailyStudent = (group?.daily_students || []).find(s => Number(s.id) === Number(studentId));
            const current = dailyStudent?.attendance_status ?? null;
            const nextStatus = current === clickedStatus ? 'none' : clickedStatus;
            handleToggleAttendance(classId, studentId, date, nextStatus, btnEl);
        }

        // Tableau mensuel : cycle 3 états Vide -> + (Présent) -> - (Absent) -> Vide
        function handleGridCellClick(classId, studentId, date, btnEl) {
            const current = btnEl?.dataset.currentStatus || '';
            let nextStatus = 'present';
            if (current === 'present') {
                nextStatus = 'absent';
            } else if (current === 'absent') {
                nextStatus = 'none';
            }
            handleToggleAttendance(classId, studentId, date, nextStatus, btnEl);
        }

        async function handleToggleAttendance(classId, studentId, date, targetStatus, triggerEl) {
            const lockKey = `${studentId}|${date}`;
            if (inFlightKeys.has(lockKey)) return;

            const group = state.payload.selected_group;
            const gridStudent = (group?.grid?.students || []).find(s => Number(s.id) === Number(studentId));
            const dailyStudent = (group?.daily_students || []).find(s => Number(s.id) === Number(studentId));
            const normalizedTarget = targetStatus === 'present' || targetStatus === 'absent' ? targetStatus : 'none';
            const optimisticStatusValue = normalizedTarget === 'none' ? null : normalizedTarget;

            // Snapshot for safe rollback on error
            const prevDailyStatus = dailyStudent ? dailyStudent.attendance_status : null;
            const prevGridCell = gridStudent?.cells?.[date] ? { ...gridStudent.cells[date] } : null;

            // 1. Instant Optimistic UI Update (0ms lag, no scroll jump!)
            inFlightKeys.add(lockKey);
            if (triggerEl) triggerEl.dataset.saving = '1';

            if (dailyStudent && date === state.payload.date) {
                dailyStudent.attendance_status = optimisticStatusValue;
                patchDailyRowDom(studentId, optimisticStatusValue, null);
                patchCountersDom(classId);
            }

            if (gridStudent && gridStudent.cells && gridStudent.cells[date]) {
                let optimisticCell;
                if (normalizedTarget === 'present') {
                    const optimisticPaid = (gridStudent.sessions_left || 0) > 0;
                    optimisticCell = {
                        ...gridStudent.cells[date],
                        status: 'present',
                        symbol: '+',
                        payment_state: optimisticPaid ? 'paid' : 'unpaid',
                        cell_state: optimisticPaid ? 'present_paid' : 'present_unpaid',
                    };
                } else if (normalizedTarget === 'absent') {
                    optimisticCell = {
                        ...gridStudent.cells[date],
                        status: 'absent',
                        symbol: '-',
                        payment_state: 'none',
                        cell_state: 'absent',
                    };
                } else {
                    optimisticCell = {
                        ...gridStudent.cells[date],
                        status: null,
                        symbol: '',
                        payment_state: 'none',
                        cell_state: 'empty',
                    };
                }
                gridStudent.cells[date] = optimisticCell;
                patchGridRowCellsDom(group, studentId, { [date]: optimisticCell });
            }

            // 2. Background JSON Sync + Authoritative Reconciliation
            try {
                const res = await fetch(ATTENDANCE_CONFIG.routes.toggle, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': ATTENDANCE_CONFIG.csrf,
                    },
                    body: JSON.stringify({
                        class_id: classId,
                        student_id: studentId,
                        date: date,
                        status: normalizedTarget,
                        end_month: state.endMonth,
                    }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || ATTENDANCE_CONFIG.i18n.connectionError);
                }

                // Reconcile authoritative state (FIFO paid/unpaid across entire student row + exact balances)
                if (gridStudent) {
                    gridStudent.sessions_left = data.sessions_left;
                    gridStudent.financials = data.financials;
                    if (data.cells) {
                        gridStudent.cells = { ...gridStudent.cells, ...data.cells };
                        patchGridRowCellsDom(group, studentId, data.cells);
                    }
                }

                if (dailyStudent) {
                    dailyStudent.sessions_left = data.sessions_left;
                    dailyStudent.financials = data.financials;
                    if (date === state.payload.date) {
                        dailyStudent.attendance_status = data.status ?? null;
                        dailyStudent.payment_state = data.cells?.[date]?.payment_state ?? 'none';
                        patchDailyRowDom(studentId, dailyStudent.attendance_status, dailyStudent);
                        patchCountersDom(classId);
                    } else {
                        const creditEl = document.getElementById(`daily-credit-${studentId}`);
                        if (creditEl) creditEl.innerHTML = formatStudentCreditBadge(dailyStudent);
                    }
                }

                const stoppedStudent = (group?.stopped_students || []).find(s => Number(s.id) === Number(studentId));
                if (stoppedStudent) {
                    stoppedStudent.sessions_left = data.sessions_left;
                    stoppedStudent.financials = data.financials;
                    if (date === state.payload.date) {
                        stoppedStudent.attendance_status = data.status ?? null;
                    }
                }

                showToast(data.message || ATTENDANCE_CONFIG.i18n.saved);
            } catch (err) {
                console.error(err);
                // Rollback optimistic update cleanly
                if (dailyStudent && date === state.payload.date) {
                    dailyStudent.attendance_status = prevDailyStatus;
                    patchDailyRowDom(studentId, prevDailyStatus, dailyStudent);
                    patchCountersDom(classId);
                }
                if (gridStudent && prevGridCell) {
                    gridStudent.cells[date] = prevGridCell;
                    patchGridRowCellsDom(group, studentId, { [date]: prevGridCell });
                }
                showToast(err.message || ATTENDANCE_CONFIG.i18n.connectionError, true);
            } finally {
                inFlightKeys.delete(lockKey);
                if (triggerEl) delete triggerEl.dataset.saving;
            }
        }

        function toggleStoppedDrawer() {
            state.stoppedDrawerOpen = !state.stoppedDrawerOpen;
            renderSelectedGroupPanel();
        }

        function toggleStoppedInGrid() {
            state.hideStoppedInGrid = !state.hideStoppedInGrid;
            renderSelectedGroupPanel();
        }

        function openEnrollmentStatusModal(classId, studentId, targetStatus) {
            const group = state.payload.selected_group;
            const allInGroup = [...(group?.daily_students || []), ...(group?.stopped_students || [])];
            const student = allInGroup.find(s => Number(s.id) === Number(studentId));
            const studentName = student?.name || '';
            const groupName = group?.display_name || '';
            const isStopping = targetStatus === 'stopped';

            state.pendingStatusAction = { classId, studentId, targetStatus };

            document.getElementById('att-enroll-status-title').textContent = isStopping
                ? ATTENDANCE_CONFIG.i18n.confirmStopTitle
                : ATTENDANCE_CONFIG.i18n.confirmReactivateTitle;
            document.getElementById('att-enroll-status-target').textContent = `${studentName} — ${groupName}`;
            document.getElementById('att-enroll-status-desc').textContent = isStopping
                ? ATTENDANCE_CONFIG.i18n.confirmStopDesc
                : ATTENDANCE_CONFIG.i18n.confirmReactivateDesc;

            const confirmBtn = document.getElementById('att-enroll-status-confirm');
            confirmBtn.textContent = isStopping ? ATTENDANCE_CONFIG.i18n.stopBtn : ATTENDANCE_CONFIG.i18n.reactivateBtn;
            confirmBtn.disabled = false;
            confirmBtn.className = isStopping
                ? 'att-fast-btn min-h-[48px] rounded-xl bg-amber-600 px-5 text-sm font-extrabold text-white hover:bg-amber-700 cursor-pointer'
                : 'att-fast-btn min-h-[48px] rounded-xl bg-[#006A41] px-5 text-sm font-extrabold text-white hover:bg-[#034C3C] cursor-pointer';

            const modal = document.getElementById('enrollmentStatusModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEnrollmentStatusModal() {
            const modal = document.getElementById('enrollmentStatusModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            state.pendingStatusAction = null;
        }

        async function confirmEnrollmentStatusChange() {
            const action = state.pendingStatusAction;
            if (!action) return;

            const confirmBtn = document.getElementById('att-enroll-status-confirm');
            if (confirmBtn) confirmBtn.disabled = true;

            try {
                const url = ATTENDANCE_CONFIG.routes.enrollmentStatus
                    .replace('__GROUP__', String(action.classId))
                    .replace('__STUDENT__', String(action.studentId));

                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': ATTENDANCE_CONFIG.csrf,
                    },
                    body: JSON.stringify({
                        status: action.targetStatus,
                        view_date: state.payload.date,
                        selected_class_id: state.payload.selected_class_id,
                        end_month: state.endMonth,
                    }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || ATTENDANCE_CONFIG.i18n.connectionError);
                }

                closeEnrollmentStatusModal();
                applyNewPayload(data.payload, true);
                showToast(data.message);
            } catch (err) {
                console.error(err);
                showToast(err.message || ATTENDANCE_CONFIG.i18n.connectionError, true);
            } finally {
                if (confirmBtn) confirmBtn.disabled = false;
            }
        }

        function selectGroup(classId, closeDrawerOnCompact = false) {
            // Re-cliquer sur la carte du groupe déjà ouvert le ferme proprement et ré-ouvre "Groupes ayant cours ce jour"
            if (Number(state.payload.selected_class_id) === Number(classId)) {
                closeSelectedGroup();
                return;
            }

            if (closeDrawerOnCompact) {
                toggleAllGroupsColumn(true);
            }

            // Auto-réduction de "Groupes ayant cours ce jour" dès l'ouverture d'un groupe
            state.dayGroupsCollapsed = true;
            applyDayGroupsCollapsedState();

            fetchPageData({
                date: state.payload.date,
                groupId: classId,
                endMonth: state.endMonth,
                keepTab: false,
            });
        }

        // ---- Modal: Quick Pay from Appel du jour ----
        function showQuickPayError(msg) {
            const box = document.getElementById('qpay-error');
            if (!box) return;
            box.textContent = msg || '';
            box.classList.toggle('hidden', !msg);
        }

        function showQuickPaySuccess(msg) {
            const box = document.getElementById('qpay-success');
            if (!box) return;
            box.textContent = msg || '';
            box.classList.toggle('hidden', !msg);
        }

        function updateQuickPayPrintButtonVisual() {
            const printBtn = document.getElementById('qpay-print-btn');
            if (!printBtn) return;
            const ready = !state.quickPayDirty && Boolean(state.quickPayLastTicketUrl);
            printBtn.className = ready
                ? 'att-fast-btn inline-flex min-h-[48px] w-full items-center justify-center gap-1.5 rounded-xl border-2 border-emerald-500 bg-emerald-50 px-5 text-base font-extrabold text-emerald-900 hover:bg-emerald-100 cursor-pointer'
                : 'att-fast-btn inline-flex min-h-[48px] w-full items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-zinc-300 bg-zinc-50 px-5 text-base font-extrabold text-zinc-500 hover:bg-zinc-100 cursor-pointer';
        }

        function printQuickPayReceipt() {
            showQuickPayError(null);
            if (state.quickPayDirty || !state.quickPayLastTicketUrl) {
                showQuickPayError(ATTENDANCE_CONFIG.i18n.saveBeforePrint);
                document.getElementById('qpay-submit-btn')?.focus();
                return;
            }
            window.printThermalReceipt(state.quickPayLastTicketUrl);
        }

        function switchQuickPayMode(mode) {
            state.quickPayMode = mode;
            const sessTab = document.getElementById('qpay-tab-sessions');
            const amtTab = document.getElementById('qpay-tab-amount');
            const presets = document.getElementById('qpay-presets-wrap');
            const sessInput = document.getElementById('qpay-sessions');
            const amtInput = document.getElementById('qpay-amount');

            if (sessTab) {
                sessTab.className = mode === 'sessions'
                    ? 'att-fast-btn min-h-[46px] rounded-lg px-3 text-sm font-extrabold cursor-pointer bg-[#006A41] text-white shadow-xs'
                    : 'att-fast-btn min-h-[46px] rounded-lg px-3 text-sm font-extrabold cursor-pointer text-zinc-700 hover:bg-white/80';
            }
            if (amtTab) {
                amtTab.className = mode === 'amount'
                    ? 'att-fast-btn min-h-[46px] rounded-lg px-3 text-sm font-extrabold cursor-pointer bg-[#006A41] text-white shadow-xs'
                    : 'att-fast-btn min-h-[46px] rounded-lg px-3 text-sm font-extrabold cursor-pointer text-zinc-700 hover:bg-white/80';
            }
            if (presets) presets.classList.toggle('hidden', mode !== 'sessions');

            // Focus tactile propre sur le champ actif sans bloquer le clavier
            setTimeout(() => {
                if (mode === 'amount' && amtInput) {
                    amtInput.focus();
                    amtInput.select?.();
                } else if (sessInput) {
                    sessInput.focus();
                    sessInput.select?.();
                }
            }, 60);
        }

        function applyQuickPayPreset(sessions) {
            const sessInput = document.getElementById('qpay-sessions');
            const amtInput = document.getElementById('qpay-amount');
            if (sessInput) sessInput.value = String(sessions);
            if (amtInput && state.quickPayUnitPrice > 0) {
                amtInput.value = String(Math.floor(sessions * state.quickPayUnitPrice));
            }
            state.quickPayDirty = true;
            showQuickPaySuccess(null);
            updateQuickPayPrintButtonVisual();
        }

        function updateQuickPaySnapshot(sessionsLeft, fin) {
            document.getElementById('qpay-credit-val').textContent = `${Number(sessionsLeft || 0)} ${ATTENDANCE_CONFIG.i18n.sessionsShort}`;
            const balLbl = document.getElementById('qpay-balance-lbl');
            const balVal = document.getElementById('qpay-balance-val');
            if ((fin?.advance_amount || 0) > 0) {
                balLbl.textContent = ATTENDANCE_CONFIG.i18n.advanceAmount;
                balLbl.className = 'inline-flex rounded-full border border-purple-200 bg-purple-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-purple-800';
                balVal.textContent = `+${Number(fin.advance_amount).toLocaleString()} DA`;
                balVal.className = 'mt-1 text-sm font-black text-purple-700';
            } else {
                balLbl.textContent = ATTENDANCE_CONFIG.i18n.dueAmount;
                balLbl.className = 'text-[11px] font-bold uppercase text-zinc-500';
                balVal.textContent = `${Number(fin?.remaining_due_amount || 0).toLocaleString()} DA`;
                balVal.className = `mt-0.5 text-sm font-black ${(fin?.remaining_due_amount || 0) > 0 ? 'text-amber-700' : 'text-emerald-700'}`;
            }
        }

        function openQuickPayModal(classId, studentId) {
            const group = state.payload.selected_group;
            const allInGroup = [...(group?.daily_students || []), ...(group?.stopped_students || [])];
            const st = allInGroup.find(s => Number(s.id) === Number(studentId));
            if (!group || !st) return;

            const unitPrice = Number(group.price_per_session || 0);
            state.quickPayUnitPrice = unitPrice;
            state.quickPayLastTicketUrl = '';
            state.quickPayDirty = true;
            showQuickPayError(null);
            showQuickPaySuccess(null);
            updateQuickPayPrintButtonVisual();

            document.getElementById('qpay-student-id').value = String(studentId);
            document.getElementById('qpay-class-id').value = String(classId);
            document.getElementById('qpay-student-label').textContent = st.name || '';
            document.getElementById('qpay-group-label').textContent = group.display_name || '';
            document.getElementById('qpay-unit-price-val').textContent = `${unitPrice.toLocaleString()} DA`;

            const fin = st.financials || {};
            updateQuickPaySnapshot(st.sessions_left, fin);

            const defaultSessions = Math.max(1, Number(fin.unpaid_sessions || 4));
            document.getElementById('qpay-sessions').value = String(defaultSessions);
            document.getElementById('qpay-amount').value = unitPrice > 0 ? String(defaultSessions * unitPrice) : '';
            document.getElementById('qpay-notes').value = '';

            const modal = document.getElementById('quickPayModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            switchQuickPayMode('sessions');
        }

        function closeQuickPayModal() {
            const modal = document.getElementById('quickPayModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            showQuickPayError(null);
            showQuickPaySuccess(null);
        }

        function switchPanelTab(tab) {
            if (state.activeTab === tab) return;
            state.activeTab = tab;
            renderSelectedGroupPanel();
        }

        function shiftGridMonth(newEndMonth) {
            state.endMonth = newEndMonth;
            fetchPageData({
                date: state.payload.date,
                groupId: state.payload.selected_class_id,
                endMonth: newEndMonth,
                keepTab: true,
            });
        }

        async function cancelRegularSession(classId, date, btnEl) {
            if (!window.confirm(ATTENDANCE_CONFIG.i18n.confirmCancel)) return;
            if (btnEl) btnEl.disabled = true;

            try {
                const res = await fetch(ATTENDANCE_CONFIG.routes.cancel, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': ATTENDANCE_CONFIG.csrf,
                    },
                    body: JSON.stringify({
                        class_id: classId,
                        date: date,
                        view_date: state.payload.date,
                        selected_class_id: state.payload.selected_class_id,
                        end_month: state.endMonth,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showToast(Object.values(data.errors || {}).flat()[0] || data.message || ATTENDANCE_CONFIG.i18n.connectionError, true);
                    return;
                }
                applyNewPayload(data.payload, false);
                showToast(data.message);
            } catch (err) {
                console.error(err);
                showToast(ATTENDANCE_CONFIG.i18n.connectionError, true);
            } finally {
                if (btnEl) btnEl.disabled = false;
            }
        }

        async function deleteException(exceptionId, btnEl) {
            if (!window.confirm(ATTENDANCE_CONFIG.i18n.confirmDeleteException)) return;
            if (btnEl) btnEl.disabled = true;

            try {
                const url = ATTENDANCE_CONFIG.routes.destroyException.replace('__ID__', String(exceptionId));
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': ATTENDANCE_CONFIG.csrf,
                    },
                    body: JSON.stringify({
                        view_date: state.payload.date,
                        selected_class_id: state.payload.selected_class_id,
                        end_month: state.endMonth,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showToast(Object.values(data.errors || {}).flat()[0] || data.message || ATTENDANCE_CONFIG.i18n.connectionError, true);
                    return;
                }
                applyNewPayload(data.payload, false);
                showToast(data.message);
            } catch (err) {
                console.error(err);
                showToast(ATTENDANCE_CONFIG.i18n.connectionError, true);
            } finally {
                if (btnEl) btnEl.disabled = false;
            }
        }

        // ---- Modal: Extra Session / Move Session ----
        function populateModalSelects() {
            const allGroups = state.payload.all_groups || [];
            const optionsHtml = allGroups.map(g => `<option value="${g.id}">${esc(g.display_name)}</option>`).join('');

            ['extra-class-id', 'move-class-id'].forEach(id => {
                const sel = document.getElementById(id);
                if (!sel) return;
                const prev = sel.value;
                sel.innerHTML = optionsHtml;
                if (state.payload.selected_class_id) sel.value = String(state.payload.selected_class_id);
                else if (prev) sel.value = prev;
            });

            updateMovableDatesSelect();
        }

        async function updateMovableDatesSelect(preselectDate = null) {
            const classSel = document.getElementById('move-class-id');
            const origSel = document.getElementById('move-original-select');
            const origInput = document.getElementById('move-original-date');
            if (!classSel || !origSel || !origInput || !classSel.value) return;

            const classId = String(classSel.value);
            const cacheKey = `${classId}|${state.payload.date}`;
            let movable = null;

            if (state.payload.selected_group && String(state.payload.selected_group.id) === classId && Array.isArray(state.payload.selected_group.movable_dates)) {
                movable = state.payload.selected_group.movable_dates;
                state.movableDatesCache[cacheKey] = movable;
            } else if (Array.isArray(state.movableDatesCache[cacheKey])) {
                movable = state.movableDatesCache[cacheKey];
            } else if (state.modalTab === 'move') {
                try {
                    const res = await fetch(`${ATTENDANCE_CONFIG.routes.movableDates}?class_id=${encodeURIComponent(classId)}&date=${encodeURIComponent(state.payload.date)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        const json = await res.json();
                        movable = json.movable_dates || [];
                        state.movableDatesCache[cacheKey] = movable;
                    }
                } catch (e) {
                    movable = [];
                }
            }

            movable = movable || [];

            if (movable.length === 0) {
                origSel.innerHTML = `<option value="">${esc(ATTENDANCE_CONFIG.i18n.noMovableDates)}</option>`;
            } else {
                origSel.innerHTML = `<option value="">${esc(ATTENDANCE_CONFIG.i18n.pickOriginalDate)}</option>` + movable.map(d => {
                    const warn = d.present_count > 0 ? ` (${d.present_count} ${ATTENDANCE_CONFIG.i18n.alreadyMarkedWarning})` : '';
                    return `<option value="${esc(d.date)}" ${d.present_count > 0 ? 'disabled' : ''}>${esc(d.label)}${esc(warn)}</option>`;
                }).join('');
            }

            if (preselectDate) {
                origSel.value = preselectDate;
                origInput.value = preselectDate;
            } else if (movable.length > 0) {
                const firstFree = movable.find(d => d.present_count === 0);
                if (firstFree) {
                    origSel.value = firstFree.date;
                    origInput.value = firstFree.date;
                }
            }
        }

        function showModalError(msg) {
            const box = document.getElementById('session-modal-error');
            if (!box) return;
            box.textContent = msg || '';
            box.classList.toggle('hidden', !msg);
        }

        function switchSessionModalTab(tab) {
            state.modalTab = tab;
            showModalError(null);
            document.getElementById('extra-session-form').classList.toggle('hidden', tab !== 'extra');
            document.getElementById('move-session-form').classList.toggle('hidden', tab !== 'move');

            document.getElementById('tab-btn-extra').className = tab === 'extra'
                ? 'att-fast-btn min-h-[48px] rounded-lg px-3 text-sm sm:text-base font-extrabold cursor-pointer bg-[#006A41] text-white shadow-xs'
                : 'att-fast-btn min-h-[48px] rounded-lg px-3 text-sm sm:text-base font-extrabold cursor-pointer text-zinc-700 hover:bg-white/80';

            document.getElementById('tab-btn-move').className = tab === 'move'
                ? 'att-fast-btn min-h-[48px] rounded-lg px-3 text-sm sm:text-base font-extrabold cursor-pointer bg-[#006A41] text-white shadow-xs'
                : 'att-fast-btn min-h-[48px] rounded-lg px-3 text-sm sm:text-base font-extrabold cursor-pointer text-zinc-700 hover:bg-white/80';

            if (tab === 'move') {
                updateMovableDatesSelect();
            }
        }

        function openSessionModal(tab = 'extra', classId = null, prefillDate = null) {
            populateModalSelects();
            switchSessionModalTab(tab);

            const dateToUse = prefillDate || state.payload.date;
            if (classId) {
                const exSel = document.getElementById('extra-class-id');
                const mvSel = document.getElementById('move-class-id');
                if (exSel) exSel.value = String(classId);
                if (mvSel) mvSel.value = String(classId);
            }

            if (tab === 'extra') {
                document.getElementById('extra-date').value = dateToUse;
            } else {
                updateMovableDatesSelect(prefillDate);
                document.getElementById('move-target-date').value = state.payload.date;
            }

            const modal = document.getElementById('sessionExceptionModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeSessionModal() {
            const modal = document.getElementById('sessionExceptionModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            showModalError(null);
        }

        // ---- Event Listeners ----
        document.getElementById('btn-date-prev')?.addEventListener('click', () => {
            fetchPageData({ date: state.payload.prev_date, groupId: state.payload.selected_class_id });
        });
        document.getElementById('btn-date-next')?.addEventListener('click', () => {
            fetchPageData({ date: state.payload.next_date, groupId: state.payload.selected_class_id });
        });
        document.getElementById('btn-date-today')?.addEventListener('click', () => {
            fetchPageData({ date: state.payload.today, groupId: state.payload.selected_class_id });
        });
        document.getElementById('global-date-input')?.addEventListener('change', (e) => {
            if (e.target.value) fetchPageData({ date: e.target.value, groupId: state.payload.selected_class_id });
        });
        document.getElementById('btn-toggle-all-groups')?.addEventListener('click', () => toggleAllGroupsColumn());
        document.getElementById('btn-open-session-modal')?.addEventListener('click', () => {
            openSessionModal('extra', state.payload.selected_class_id, state.payload.date);
        });
        document.getElementById('all-groups-filter')?.addEventListener('input', (e) => {
            state.searchQuery = e.target.value || '';
            renderAllGroupsSidebar();
        });
        document.getElementById('move-class-id')?.addEventListener('change', () => updateMovableDatesSelect());
        document.getElementById('move-original-select')?.addEventListener('change', (e) => {
            if (e.target.value) document.getElementById('move-original-date').value = e.target.value;
        });

        document.getElementById('extra-session-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            showModalError(null);
            const btn = document.getElementById('extra-submit-btn');
            btn.disabled = true;

            try {
                const res = await fetch(ATTENDANCE_CONFIG.routes.extra, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': ATTENDANCE_CONFIG.csrf,
                    },
                    body: JSON.stringify({
                        class_id: Number(document.getElementById('extra-class-id').value),
                        date: document.getElementById('extra-date').value,
                        start_time: document.getElementById('extra-start-time').value || null,
                        end_time: document.getElementById('extra-end-time').value || null,
                        room_id: document.getElementById('extra-room-id').value ? Number(document.getElementById('extra-room-id').value) : null,
                        note: document.getElementById('extra-note').value || null,
                        view_date: document.getElementById('extra-date').value,
                        selected_class_id: Number(document.getElementById('extra-class-id').value),
                        end_month: state.endMonth,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showModalError(Object.values(data.errors || {}).flat()[0] || data.message || ATTENDANCE_CONFIG.i18n.connectionError);
                    return;
                }
                closeSessionModal();
                e.target.reset();
                applyNewPayload(data.payload, false);
                showToast(data.message);
            } catch (err) {
                console.error(err);
                showModalError(ATTENDANCE_CONFIG.i18n.connectionError);
            } finally {
                btn.disabled = false;
            }
        });

        document.getElementById('move-session-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            showModalError(null);
            const btn = document.getElementById('move-submit-btn');
            btn.disabled = true;

            try {
                const res = await fetch(ATTENDANCE_CONFIG.routes.move, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': ATTENDANCE_CONFIG.csrf,
                    },
                    body: JSON.stringify({
                        class_id: Number(document.getElementById('move-class-id').value),
                        original_date: document.getElementById('move-original-date').value,
                        target_date: document.getElementById('move-target-date').value,
                        start_time: document.getElementById('move-start-time').value || null,
                        end_time: document.getElementById('move-end-time').value || null,
                        room_id: document.getElementById('move-room-id').value ? Number(document.getElementById('move-room-id').value) : null,
                        note: document.getElementById('move-note').value || null,
                        view_date: document.getElementById('move-target-date').value,
                        selected_class_id: Number(document.getElementById('move-class-id').value),
                        end_month: state.endMonth,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showModalError(Object.values(data.errors || {}).flat()[0] || data.message || ATTENDANCE_CONFIG.i18n.connectionError);
                    return;
                }
                closeSessionModal();
                e.target.reset();
                applyNewPayload(data.payload, false);
                showToast(data.message);
            } catch (err) {
                console.error(err);
                showModalError(ATTENDANCE_CONFIG.i18n.connectionError);
            } finally {
                btn.disabled = false;
            }
        });

        document.getElementById('qpay-sessions')?.addEventListener('input', (e) => {
            if (state.quickPayUnitPrice > 0) {
                const sess = Math.max(0, parseInt(e.target.value || '0', 10) || 0);
                document.getElementById('qpay-amount').value = sess > 0 ? String(Math.floor(sess * state.quickPayUnitPrice)) : '';
            }
            state.quickPayDirty = true;
            showQuickPaySuccess(null);
            updateQuickPayPrintButtonVisual();
        });
        document.getElementById('qpay-amount')?.addEventListener('input', (e) => {
            if (state.quickPayUnitPrice > 0) {
                const amt = Math.max(0, parseInt(e.target.value || '0', 10) || 0);
                document.getElementById('qpay-sessions').value = String(Math.floor(amt / state.quickPayUnitPrice));
            }
            state.quickPayDirty = true;
            showQuickPaySuccess(null);
            updateQuickPayPrintButtonVisual();
        });
        document.getElementById('qpay-notes')?.addEventListener('input', () => {
            if (parseInt(document.getElementById('qpay-amount')?.value || '0', 10) > 0) {
                state.quickPayDirty = true;
                updateQuickPayPrintButtonVisual();
            }
        });

        document.getElementById('quick-pay-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            showQuickPayError(null);
            showQuickPaySuccess(null);
            const btn = document.getElementById('qpay-submit-btn');
            const studentId = Number(document.getElementById('qpay-student-id').value);
            const classId = Number(document.getElementById('qpay-class-id').value);
            const sessionsPurchased = Math.max(0, parseInt(document.getElementById('qpay-sessions').value || '0', 10) || 0);
            const amount = Math.max(0, parseInt(document.getElementById('qpay-amount').value || '0', 10) || 0);
            const notes = document.getElementById('qpay-notes').value || null;

            if (amount <= 0) {
                showQuickPayError(ATTENDANCE_CONFIG.i18n.invalidAmount);
                return;
            }

            btn.disabled = true;

            try {
                const res = await fetch(ATTENDANCE_CONFIG.routes.storePayment, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': ATTENDANCE_CONFIG.csrf,
                    },
                    body: JSON.stringify({
                        student_id: studentId,
                        class_id: classId,
                        sessions_purchased: sessionsPurchased,
                        amount: amount,
                        notes: notes,
                        paid_on: state.payload.today || state.payload.date,
                        view_date: state.payload.date,
                        end_month: state.endMonth,
                    }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    showQuickPayError(Object.values(data.errors || {}).flat()[0] || data.message || ATTENDANCE_CONFIG.i18n.connectionError);
                    return;
                }

                // Mise à jour en place (sans fermer le groupe, sans perdre les présences, SANS impression ni onglet)
                const group = state.payload.selected_group;
                if (group && Number(group.id) === classId) {
                    const gridStudent = (group.grid?.students || []).find(s => Number(s.id) === studentId);
                    if (gridStudent) {
                        gridStudent.sessions_left = data.sessions_left;
                        gridStudent.financials = data.financials;
                        if (data.cells) {
                            gridStudent.cells = { ...gridStudent.cells, ...data.cells };
                            patchGridRowCellsDom(group, studentId, data.cells);
                        }
                    }

                    const dailyStudent = (group.daily_students || []).find(s => Number(s.id) === studentId);
                    if (dailyStudent) {
                        dailyStudent.sessions_left = data.sessions_left;
                        dailyStudent.financials = data.financials;
                        const creditEl = document.getElementById(`daily-credit-${studentId}`);
                        if (creditEl) creditEl.innerHTML = formatStudentCreditBadge(dailyStudent);
                    }

                    const stoppedStudent = (group.stopped_students || []).find(s => Number(s.id) === studentId);
                    if (stoppedStudent) {
                        stoppedStudent.sessions_left = data.sessions_left;
                        stoppedStudent.financials = data.financials;
                    }
                }

                // Met à jour l'aperçu dans la modale et lie le reçu prêt à imprimer en 1 tap (iframe caché)
                updateQuickPaySnapshot(data.sessions_left, data.financials);
                state.quickPayLastTicketUrl = data.ticket_url || '';
                state.quickPayDirty = false;
                document.getElementById('qpay-sessions').value = '0';
                document.getElementById('qpay-amount').value = '';
                document.getElementById('qpay-notes').value = '';
                updateQuickPayPrintButtonVisual();
                showQuickPaySuccess(ATTENDANCE_CONFIG.i18n.paymentSavedPromptPrint);
                showToast(data.message || ATTENDANCE_CONFIG.i18n.paymentSaved);
            } catch (err) {
                console.error(err);
                showQuickPayError(ATTENDANCE_CONFIG.i18n.connectionError);
            } finally {
                btn.disabled = false;
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeSessionModal();
                closeEnrollmentStatusModal();
                closeQuickPayModal();
            }
        });

        initAllGroupsColumnState();
        renderAll();
    </script>
</x-layouts.admin>
