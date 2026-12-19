@props(['excursion', 'isPast' => false])

<article class="group flex flex-col justify-between rounded-3xl border {{ $isPast ? 'border-slate-200 bg-slate-50/90' : 'border-slate-200 bg-white' }} p-6 shadow-sm transition-all duration-200 hover:border-[#006A41] hover:shadow-md">
    <a href="{{ route('admin.excursions.show', $excursion) }}" class="block">
        <div class="flex items-start justify-between gap-2">
            <div>
                <span class="inline-flex items-center rounded-full {{ $isPast ? 'bg-slate-200 text-slate-700' : 'bg-blue-50 text-blue-700' }} px-2.5 py-1 text-xs font-bold">
                    {{ $excursion->date->format('d/m/Y') }}
                    @if($isPast) ({{ __('Terminée') }}) @endif
                </span>
                <h3 class="mt-3 text-xl font-bold text-slate-900 group-hover:text-[#006A41]">{{ $excursion->name }}</h3>
                <p class="text-sm text-slate-500 mt-1 flex items-center gap-1">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ $excursion->destination }}</span>
                </p>
                <p class="mt-1 text-xs font-bold text-emerald-700">
                    {{ __('Tarif') }} : {{ number_format($excursion->price) }} DA
                </p>
            </div>
        </div>

        <div class="mt-5 flex items-center justify-between border-t {{ $isPast ? 'border-slate-200' : 'border-slate-100' }} pt-4">
            <div>
                <p class="text-xs font-semibold text-slate-400">{{ __('Participants') }}</p>
                <p class="text-lg font-black text-slate-800">{{ $excursion->participants_count }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs font-semibold text-slate-400">{{ __('Bénéfice Net') }}</p>
                <p class="text-lg font-black {{ $excursion->net_profit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ number_format($excursion->net_profit) }} DA
                </p>
            </div>
        </div>
    </a>

    <!-- Tactile Actions (accessible on both Upcoming and Past excursions) -->
    <div class="mt-4 flex flex-wrap items-center justify-between gap-2.5 border-t border-slate-200/80 pt-3.5">
        <a href="{{ route('admin.excursions.show', $excursion) }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100">
            {{ __('Gérer') }}
        </a>

        <div class="flex items-center gap-2.5">
            <button
                type="button"
                onclick="openEditExcursionModal(this)"
                data-id="{{ $excursion->id }}"
                data-name="{{ $excursion->name }}"
                data-destination="{{ $excursion->destination }}"
                data-date="{{ $excursion->date->format('Y-m-d') }}"
                data-price="{{ $excursion->price }}"
                data-details="{{ $excursion->details ?? '' }}"
                data-participants-count="{{ $excursion->participants_count }}"
                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-extrabold text-blue-800 hover:bg-blue-100 cursor-pointer"
                title="{{ __('Modifier l\'excursion') }}"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>{{ __('Modifier') }}</span>
            </button>

            <button
                type="button"
                onclick="openDeleteExcursionModal(this)"
                data-id="{{ $excursion->id }}"
                data-name="{{ $excursion->name }}"
                data-participants-count="{{ $excursion->participants_count }}"
                data-revenue="{{ $excursion->total_revenue }}"
                data-expenses="{{ $excursion->total_expenses }}"
                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-extrabold text-red-700 hover:bg-red-100 cursor-pointer"
                title="{{ __('Supprimer') }}"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>{{ __('Supprimer') }}</span>
            </button>
        </div>
    </div>
</article>
