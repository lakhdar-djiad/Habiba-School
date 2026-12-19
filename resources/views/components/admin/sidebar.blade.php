@props([
    'currentRoute' => 'admin.attendance',
])

@php
    $navGroups = [
        'Administration' => [
            ['name' => 'Emplois du Temps', 'route' => 'admin.schedule.index', 'icon' => 'calendar'],
            ['name' => 'Présences', 'route' => 'admin.attendance', 'icon' => 'grid'],
        ],
        'Logistique' => [
            ['name' => 'Étudiants', 'route' => 'admin.students.index', 'icon' => 'user'],
            ['name' => 'Groupes', 'route' => 'admin.groups', 'icon' => 'layers'],
            ['name' => 'Cours', 'route' => 'admin.courses.index', 'icon' => 'book'],
            ['name' => 'Enseignants', 'route' => 'admin.employees.index', 'icon' => 'users'],
            ['name' => 'Salles', 'route' => 'admin.classrooms.index', 'icon' => 'building'],
        ],
        'Finances' => [
            ['name' => 'Paiements Élèves', 'route' => 'admin.payments', 'icon' => 'wallet'],
            ['name' => 'Paiements Profs', 'route' => 'admin.employee-payments.index', 'icon' => 'credit-card'],
            ['name' => 'Comptabilité', 'route' => 'admin.accounting.index', 'icon' => 'chart-bar'],
        ]
    ];
@endphp

<aside
    id="admin-sidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full lg:translate-x-0 flex-col overflow-hidden transition-transform duration-300 ease-in-out"
    style="background-color: var(--lumina-sidebar-bg);"
>
    <!-- Logo & Title -->
    <div class="sidebar-brand shrink-0 p-6">
        <div class="flex items-center gap-3">
            <img src="/images/logo.jpg" alt="Habiba School Logo" class="h-12 w-12 rounded-xl object-cover shadow-md transition-transform duration-200 hover:scale-105" onerror="this.src='/favicon.ico'">
            <div class="sidebar-label flex flex-col">
                <h1 class="font-calibri text-2xl font-bold leading-tight" style="color: var(--lumina-primary-dark);">
                    Habiba School
                </h1>
                <span class="text-xs font-bold tracking-tight" style="color: var(--lumina-text-muted);">
                    {{ __('Administration') }}
                </span>
            </div>
        </div>
    </div>


    <!-- Navigation Menu -->
    <nav class="flex-1 flex flex-col gap-4 overflow-y-auto pl-4 pr-0 pb-4">
        @foreach($navGroups as $groupLabel => $items)
            <div>
                <div class="sidebar-group-label px-4 mb-1 text-[11px] font-bold uppercase tracking-[1.1px]" style="color: #64748B;">
                    {{ __($groupLabel) }}
                </div>
                <div class="flex flex-col gap-0.5">
                    @foreach($items as $item)
                        @php
                            $isActive = request()->routeIs($item['route'].'*');
                        @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            title="{{ __($item['name']) }}"
                            class="sidebar-link group relative flex items-center gap-4 px-4 py-2.5 text-sm transition-all duration-200 {{ $isActive ? (app()->getLocale() === 'ar' ? 'rounded-r-2xl' : 'rounded-l-2xl').' bg-[#F3F8F5] font-bold' : 'rounded-xl mr-4 hover:bg-white/30 font-medium' }}"
                            style="color: var(--lumina-primary-dark);"
                        >
                            <span class="flex h-5 w-5 items-center justify-center transition-transform duration-200 {{ $isActive ? '' : 'group-hover:scale-110' }}">
                                @switch($item['icon'])
                                    @case('grid')
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                        @break
                                    @case('user-plus')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v6m3-3h-6m-6 8a6 6 0 1112 0H3zm6-10a4 4 0 100-8 4 4 0 000 8z"/></svg>
                                        @break
                                    @case('user')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        @break
                                    @case('users')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2a3 3 0 00-5-2.83M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2a3 3 0 015-2.83m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        @break
                                    @case('book')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        @break
                                    @case('layers')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7l8-4 8 4-8 4-8-4zm0 5l8 4 8-4m-16 5l8 4 8-4"/></svg>
                                        @break
                                    @case('building')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4"/></svg>
                                        @break
                                    @case('calendar')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        @break
                                    @case('wallet')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                        @break
                                    @case('credit-card')
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
                                        @break
                                    @case('chart-bar')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                        @break
                                @endswitch
                            </span>
                            <span class="sidebar-label tracking-tight">{{ __($item['name']) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <!-- Excursions button -->
    <div class="sidebar-block shrink-0 px-6 pt-4 pb-2">
        <a href="{{ route('admin.excursions.index') }}" title="{{ __('Excursions') }}" class="sidebar-btn flex w-full items-center gap-3 rounded-lg px-4 py-3 text-sm font-bold text-white transition-all duration-200" style="background-color: var(--lumina-primary-dark); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);">
            <!-- Bus Icon -->
            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M8 21a2 2 0 100-4 2 2 0 000 4z" />
                <path d="M16 21a2 2 0 100-4 2 2 0 000 4z" />
                <path d="M4 17h16a2 2 0 002-2v-5a2 2 0 00-2-2H4a2 2 0 00-2 2v5a2 2 0 002 2z" />
                <path d="M4 8v-2a2 2 0 012-2h12a2 2 0 012 2v2" />
                <path d="M16 8v3" />
                <path d="M8 8v3" />
            </svg>
            <span class="sidebar-label">{{ __('Excursions') }}</span>
        </a>
    </div>

    <!-- Paramètres footer (Déconnexion & Sauvegarde Excel déplacés dans Paramètres pour éviter les clics accidentels) -->
    <div class="sidebar-block shrink-0 border-t p-6" style="border-color: rgba(226, 232, 240, 0.5);">
        @php
            $isSettingsActive = request()->routeIs('admin.settings*');
        @endphp
        <a
            href="{{ route('admin.settings') }}"
            title="{{ __('Paramètres') }}"
            class="sidebar-btn flex w-full items-center gap-3 rounded-lg px-4 py-3 text-sm font-semibold transition-all duration-200 {{ $isSettingsActive ? 'bg-[#F3F8F5] font-bold' : 'hover:bg-white/40' }}"
            style="color: var(--lumina-primary-dark);"
        >
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span class="sidebar-label">{{ __('Paramètres') }}</span>
        </a>
    </div>
</aside>
