<x-layouts.admin title="Comptabilité">
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <!-- En-tête -->
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 font-bold">Comptabilité & Finances ✨</h1>
                <p class="text-gray-500 text-sm mt-1">Tableau de bord financier de l'établissement</p>
            </div>
            
        </div>

        <!-- Filtres temporels -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 mb-8">
            <form method="GET" action="{{ route('admin.accounting.index') }}" class="flex flex-col sm:flex-row items-center gap-4">
                <div class="flex items-center space-x-2">
                    <span class="text-sm font-medium text-slate-700">Période :</span>
                    <select name="period" onchange="this.form.submit()" class="form-select text-sm py-1.5 pl-3 pr-8 rounded-lg border-slate-200 hover:border-slate-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                        <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Aujourd'hui</option>
                        <option value="month" {{ $period === 'month' ? 'selected' : '' }}>Ce mois-ci</option>
                        <option value="year" {{ $period === 'year' ? 'selected' : '' }}>Cette année scolaire</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Personnalisée</option>
                    </select>
                </div>
                
                @if($period === 'custom')
                <div class="flex items-center space-x-2">
                    <input type="date" name="start_date" value="{{ request('start_date', $startDate ? $startDate->format('Y-m-d') : '') }}" class="form-input text-sm py-1.5 rounded-lg border-slate-200">
                    <span class="text-slate-400">-</span>
                    <input type="date" name="end_date" value="{{ request('end_date', $endDate ? $endDate->format('Y-m-d') : '') }}" class="form-input text-sm py-1.5 rounded-lg border-slate-200">
                    <button type="submit" class="btn bg-indigo-500 hover:bg-indigo-600 text-white text-sm py-1.5 px-3 rounded-lg">{{ __('Filtrer') }}</button>
                </div>
                @endif
                
                <div class="ml-auto text-sm text-slate-500">
                    Bilan du <strong>{{ $startDate ? $startDate->format('d/m/Y') : 'N/A' }}</strong> au <strong>{{ $endDate ? $endDate->format('d/m/Y') : 'N/A' }}</strong>
                </div>
            </form>
        </div>

        <!-- Cartes KPIs -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <!-- Total Recettes -->
            <div class="flex flex-col bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 flex-grow">
                    <header class="flex justify-between items-start mb-2">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Recettes</div>
                        <div class="p-2 bg-emerald-50 text-emerald-500 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        </div>
                    </header>
                    <div class="text-2xl font-bold text-slate-800">{{ number_format($totalRecettes) }} <span class="text-sm font-medium text-slate-500">DA</span></div>
                </div>
            </div>

            <!-- Total Règlements Enseignants -->
            <div class="flex flex-col bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 flex-grow">
                    <header class="flex justify-between items-start mb-2">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Règlements Profs</div>
                        <div class="p-2 bg-rose-50 text-rose-500 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                        </div>
                    </header>
                    <div class="text-2xl font-bold text-slate-800">{{ number_format($totalDepenses ?? $totalReglements) }} <span class="text-sm font-medium text-slate-500">DA</span></div>
                    @if(($excursionDepenses ?? 0) > 0)
                        <div class="text-[11px] text-slate-400 mt-1">{{ __('Profs') }}: {{ number_format($totalReglements) }} • {{ __('Excursions') }}: {{ number_format($excursionDepenses) }}</div>
                    @endif
                </div>
            </div>

            <!-- Bénéfice Net -->
            <div class="flex flex-col bg-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 flex-grow">
                    <header class="flex justify-between items-start mb-2">
                        <div class="text-xs font-semibold text-indigo-200 uppercase tracking-wider">Bénéfice Net (Part École)</div>
                        <div class="p-2 bg-slate-700 text-indigo-300 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        </div>
                    </header>
                    <div class="text-2xl font-bold text-white">{{ number_format($beneficeNet) }} <span class="text-sm font-medium text-indigo-200">DA</span></div>
                </div>
            </div>

            <!-- Créances en Cours -->
            <div class="flex flex-col bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden relative">
                <div class="absolute top-0 right-0 p-2 opacity-10"><svg class="w-16 h-16" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.31-8.86c-1.77-.45-2.34-.94-2.34-1.67 0-.84.79-1.43 2.1-1.43 1.38 0 1.9.66 1.94 1.64h1.71c-.05-1.34-.87-2.57-2.49-2.97V5H10.9v1.69c-1.51.32-2.72 1.3-2.72 2.81 0 1.79 1.49 2.69 3.66 3.21 1.95.46 2.34 1.15 2.34 1.87 0 .53-.39 1.64-2.25 1.64-1.74 0-2.1-.96-2.17-1.92H8c.08 1.66 1.12 2.89 2.9 3.25V19h2.33v-1.6c1.69-.3 2.89-1.33 2.89-2.9 0-2.24-1.78-2.88-3.81-3.36z"/></svg></div>
                <div class="p-5 flex-grow z-10">
                    <header class="mb-2">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Créances en Cours (Total)</div>
                    </header>
                    <div class="text-2xl font-bold text-amber-500">{{ number_format($creancesCours) }} <span class="text-sm font-medium text-slate-500">DA</span></div>
                    <div class="text-xs text-slate-400 mt-1">Dettes globales non filtrées</div>
                </div>
            </div>

            <!-- Avances Trésorerie -->
            <div class="flex flex-col bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden relative">
                <div class="absolute top-0 right-0 p-2 opacity-10"><svg class="w-16 h-16" fill="currentColor" viewBox="0 0 24 24"><path d="M11 7h2v2h-2zm0 4h2v6h-2zm1-9C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/></svg></div>
                <div class="p-5 flex-grow z-10">
                    <header class="mb-2">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Avances Trésorerie (Total)</div>
                    </header>
                    <div class="text-2xl font-bold text-blue-500">{{ number_format($avancesTresorerie) }} <span class="text-sm font-medium text-slate-500">DA</span></div>
                    <div class="text-xs text-slate-400 mt-1">Crédits globaux non filtrés</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <!-- Synthèse par Groupe -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="font-bold text-slate-800">Synthèse par Groupe / Cours</h2>
                    <p class="text-xs text-slate-500">Pour la période sélectionnée</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-slate-500 bg-slate-50 uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Groupe / Cours</th>
                                <th class="px-5 py-3 font-semibold text-right">Inscrits</th>
                                <th class="px-5 py-3 font-semibold text-right">Généré</th>
                                <th class="px-5 py-3 font-semibold text-right">Part Prof</th>
                                <th class="px-5 py-3 font-semibold text-right">Marge École</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($groupSynthesis as $group)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-slate-800">{{ $group['name'] }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-right font-medium">{{ $group['students_count'] }}</td>
                                    <td class="px-5 py-3 text-right font-bold text-slate-700">{{ number_format($group['total_generated']) }}</td>
                                    <td class="px-5 py-3 text-right font-medium text-rose-500">{{ number_format($group['teacher_part']) }}</td>
                                    <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ number_format($group['school_part']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-slate-500">Aucune donnée pour cette période.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Journal de Caisse -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="font-bold text-slate-800">Historique des Mouvements</h2>
                    <p class="text-xs text-slate-500">Journal de caisse récent</p>
                </div>
                <div class="overflow-x-auto max-h-[500px] overflow-y-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-slate-500 bg-slate-50 uppercase border-b border-slate-200 sticky top-0">
                            <tr>
                                <th class="px-5 py-3 font-semibold">{{ __('Date') }}</th>
                                <th class="px-5 py-3 font-semibold">Type & Contact</th>
                                <th class="px-5 py-3 font-semibold text-right">{{ __('Montant') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($journal as $entry)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <div class="font-medium text-slate-800">{{ $entry['date']->format('d/m/Y') }}</div>
                                        <div class="text-xs text-slate-500">{{ $entry['date']->format('H:i') }}</div>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-slate-800">{{ $entry['type'] }}</div>
                                        <div class="text-xs text-slate-500">{{ $entry['concerned'] }} • Réf: {{ $entry['ref'] }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <span class="inline-flex font-bold px-2.5 py-1 rounded-full text-xs {{ $entry['is_positive'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                                {{ $entry['is_positive'] ? '+' : '-' }} {{ number_format($entry['amount']) }} DA
                                            </span>
                                            @if(!empty($entry['manage_url']))
                                                <a href="{{ $entry['manage_url'] }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-slate-200 px-2 text-xs font-bold text-slate-600 hover:bg-slate-100" title="{{ __('Corriger / Gérer') }}">✏️</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-8 text-center text-slate-500">Aucun mouvement pour cette période.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
