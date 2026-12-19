<x-layouts.admin>
    <div class="mx-auto w-full max-w-7xl space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">{{ __('Excursions') }}</h1>
                <p class="text-slate-500 text-sm mt-1">{{ __('Gérez vos sorties, voyages et participants') }}</p>
            </div>
            
            <div class="flex items-center gap-2">
                <!-- Add New Button -->
                <button onclick="document.getElementById('createExcursionModal').showModal()" class="inline-flex items-center gap-2 rounded-xl bg-[#006A41] px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#034C3C] transition-colors">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('Nouvelle Excursion') }}
                </button>
            </div>
        </div>

        <!-- Global KPI -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Bénéfice Global des Excursions') }}</p>
                <p class="mt-2 text-4xl font-black {{ $totalProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ number_format($totalProfit) }} DA
                </p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Toutes excursions confondues') }}</p>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                <p class="text-sm font-bold">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">
                <p class="text-sm font-bold">{{ session('error') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">
                <ul class="list-disc pl-5 text-sm font-semibold space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Upcoming Excursions -->
        <h2 class="text-xl font-bold text-slate-800 mt-8 mb-4">{{ __('Excursions Planifiées') }}</h2>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($upcomingExcursions as $excursion)
                @include('admin.excursions.partials.excursion-card', ['excursion' => $excursion])
            @empty
                <div class="col-span-full rounded-3xl border border-dashed border-slate-300 p-12 text-center text-slate-500">
                    <p class="text-sm font-semibold">{{ __('Aucune excursion planifiée.') }}</p>
                </div>
            @endforelse
        </div>

        <!-- Past Excursions -->
        <h2 class="text-xl font-bold text-slate-800 mt-10 mb-4">{{ __('Excursions Passées') }}</h2>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($pastExcursions as $excursion)
                @include('admin.excursions.partials.excursion-card', ['excursion' => $excursion, 'isPast' => true])
            @empty
                <div class="col-span-full rounded-3xl border border-dashed border-slate-300 p-12 text-center text-slate-500">
                    <p class="text-sm font-semibold">{{ __('Aucun historique d\'excursion.') }}</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Create Excursion Modal -->
    <dialog id="createExcursionModal" class="w-full max-w-lg rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm">
        <form method="POST" action="{{ route('admin.excursions.store') }}" class="flex flex-col">
            @csrf
            <div class="border-b border-slate-100 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-800">{{ __('Nouvelle Excursion') }}</h2>
                <button type="button" onclick="document.getElementById('createExcursionModal').close()" class="text-slate-400 hover:text-slate-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Nom de l\'excursion *') }}</label>
                    <input type="text" name="name" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-[#006A41] focus:ring-1 focus:ring-[#006A41]" placeholder="Ex: Voyage de fin d'année">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Destination *') }}</label>
                    <input type="text" name="destination" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-[#006A41] focus:ring-1 focus:ring-[#006A41]" placeholder="Ex: Tipaza, Jijel...">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Date *') }}</label>
                        <input type="date" name="date" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-[#006A41] focus:ring-1 focus:ring-[#006A41]">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Prix du billet (DA) *') }}</label>
                        <input type="number" name="price" min="0" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-[#006A41] focus:ring-1 focus:ring-[#006A41]" placeholder="Ex: 2500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Détails (Optionnel)') }}</label>
                    <textarea name="details" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-[#006A41] focus:ring-1 focus:ring-[#006A41]" placeholder="Lieu de rendez-vous, horaire, etc..."></textarea>
                </div>
            </div>
            
            <div class="border-t border-slate-100 bg-slate-50 px-6 py-4 flex justify-end gap-3 rounded-b-2xl">
                <button type="button" onclick="document.getElementById('createExcursionModal').close()" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200 transition-colors">{{ __('Annuler') }}</button>
                <button type="submit" class="rounded-xl bg-[#006A41] px-5 py-2 text-sm font-bold text-white hover:bg-[#034C3C] transition-colors">{{ __('Créer l\'excursion') }}</button>
            </div>
        </form>
    </dialog>

    @include('admin.excursions.partials.excursion-modals')
</x-layouts.admin>
