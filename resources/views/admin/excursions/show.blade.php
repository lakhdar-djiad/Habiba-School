<x-layouts.admin :title="__('Excursions') . ' - ' . $excursion->name" :current-route="'admin.excursions.index'">
    @php
        $isPast = $excursion->date && $excursion->date->lt(now()->startOfDay());
        $isRtl = app()->getLocale() === 'ar';
        $partUpdateTpl = route('admin.excursions.participants.update', ['participant' => '__ID__']);
        $partDeleteTpl = route('admin.excursions.participants.destroy', ['participant' => '__ID__']);
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        <!-- Header (Edit & Delete always accessible, even on past excursions!) -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-200 pb-5">
            <div class="flex items-start gap-3">
                <a href="{{ route('admin.excursions.index') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">{{ $excursion->name }}</h1>
                        @if($isPast)
                            <span class="inline-flex items-center rounded-full bg-slate-200 px-3 py-1 text-xs font-extrabold text-slate-700">
                                {{ __('Excursion terminée') }}
                            </span>
                        @endif
                    </div>
                    <p class="text-slate-500 text-sm mt-1 font-semibold">
                        {{ $excursion->date->format('d/m/Y') }} • {{ $excursion->destination }} • {{ __('Tarif') }} : <strong class="text-emerald-700">{{ number_format($excursion->price) }} DA</strong>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    onclick="document.getElementById('addParticipantModal').showModal()"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#006A41] px-4 text-sm font-extrabold text-white shadow-sm hover:bg-[#034C3C] cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v6m3-3h-6m-6 8a6 6 0 1112 0H3zm6-10a4 4 0 100-8 4 4 0 000 8z"/></svg>
                    <span>{{ __('Ajouter Participant') }}</span>
                </button>

                <button
                    type="button"
                    onclick="openEditExcursionModal(this)"
                    data-id="{{ $excursion->id }}"
                    data-name="{{ $excursion->name }}"
                    data-destination="{{ $excursion->destination }}"
                    data-date="{{ $excursion->date->format('Y-m-d') }}"
                    data-price="{{ $excursion->price }}"
                    data-details="{{ $excursion->details ?? '' }}"
                    data-participants-count="{{ $excursion->participants->count() }}"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-4 text-sm font-extrabold text-blue-800 hover:bg-blue-100 cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>{{ __('Modifier l\'excursion') }}</span>
                </button>

                <button
                    type="button"
                    onclick="openDeleteExcursionModal(this)"
                    data-id="{{ $excursion->id }}"
                    data-name="{{ $excursion->name }}"
                    data-participants-count="{{ $excursion->participants->count() }}"
                    data-revenue="{{ $excursion->total_revenue }}"
                    data-expenses="{{ $excursion->total_expenses }}"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-4 text-sm font-extrabold text-red-700 hover:bg-red-100 cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>{{ __('Supprimer') }}</span>
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                <p class="text-sm font-bold">{{ session('success') }}</p>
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

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Financial Summary & Expenses (Left Col) -->
            <div class="lg:col-span-1 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">{{ __('Bilan Financier') }}</h3>

                    <div class="space-y-3.5">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-slate-500">{{ __('Recettes encaissées') }}</span>
                            <span class="font-bold text-emerald-700">{{ number_format($excursion->total_revenue) }} DA</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-slate-500">{{ __('Reste à encaisser') }}</span>
                            <span class="font-bold text-amber-700">{{ number_format($excursion->total_remaining) }} DA</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-slate-500">{{ __('Dépenses Totales') }}</span>
                            <span class="font-bold text-rose-600">- {{ number_format($excursion->total_expenses) }} DA</span>
                        </div>
                        <div class="pt-3.5 border-t border-slate-100 flex justify-between items-center">
                            <span class="text-sm font-bold text-slate-800">{{ __('Bénéfice Net') }}</span>
                            <span class="text-xl font-black {{ $excursion->net_profit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ number_format($excursion->net_profit) }} DA
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Expenses Form -->
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">{{ __('Dépenses / Charges') }}</h3>
                    <form method="POST" action="{{ route('admin.excursions.expenses', $excursion) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Location Bus (DA)') }}</label>
                            <input type="number" name="bus_expense" min="0" value="{{ $excursion->bus_expense }}" class="w-full min-h-[44px] rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold outline-none focus:border-[#006A41]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Assurance (DA)') }}</label>
                            <input type="number" name="insurance_expense" min="0" value="{{ $excursion->insurance_expense }}" class="w-full min-h-[44px] rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold outline-none focus:border-[#006A41]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Autres Frais (DA)') }}</label>
                            <input type="number" name="other_expenses" min="0" value="{{ $excursion->other_expenses }}" class="w-full min-h-[44px] rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold outline-none focus:border-[#006A41]">
                        </div>

                        <button type="submit" class="w-full min-h-[46px] rounded-xl bg-slate-800 px-4 text-sm font-bold text-white hover:bg-slate-700 cursor-pointer">
                            {{ __('Enregistrer Dépenses') }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Participants Table (Right Col) -->
            <div class="lg:col-span-2">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">{{ __('Liste des Participants') }} ({{ $excursion->participants->count() }})</h3>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3.5 py-3 font-bold">{{ __('Nom Complet') }}</th>
                                    <th class="px-3.5 py-3 font-bold text-right">{{ __('Tarif / Versé') }}</th>
                                    <th class="px-3.5 py-3 font-bold text-center">{{ __('Statut') }}</th>
                                    <th class="px-3.5 py-3 font-bold text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($excursion->participants as $participant)
                                    @php
                                        $participant->setRelation('excursion', $excursion);
                                        $pStatus = $participant->payment_status;
                                    @endphp
                                    <tr class="border-b border-slate-100 hover:bg-slate-50/50">
                                        <td class="px-3.5 py-3">
                                            <p class="font-bold text-slate-900">{{ $participant->last_name }} {{ $participant->first_name }}</p>
                                            <p class="text-xs text-slate-500">{{ $participant->phone ?? '-' }}</p>
                                            @if($participant->notes)
                                                <p class="text-[11px] text-slate-400 italic mt-0.5">{{ $participant->notes }}</p>
                                            @endif
                                        </td>
                                        <td class="px-3.5 py-3 text-right whitespace-nowrap">
                                            <p class="font-extrabold text-emerald-700">{{ number_format($participant->effective_paid_amount) }} / {{ number_format($participant->expected_fee) }} DA</p>
                                            @if($participant->discount > 0)
                                                <p class="text-[11px] font-semibold text-blue-600">{{ __('Remise') }}: -{{ number_format($participant->discount) }} DA</p>
                                            @endif
                                            @if($participant->remaining_amount > 0)
                                                <p class="text-[11px] font-bold text-amber-700">{{ __('Reste') }}: {{ number_format($participant->remaining_amount) }} DA</p>
                                            @endif
                                        </td>
                                        <td class="px-3.5 py-3 text-center">
                                            @if($pStatus === 'paid')
                                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-extrabold text-emerald-800">{{ __('Payé') }}</span>
                                            @elseif($pStatus === 'partial')
                                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-extrabold text-amber-900">{{ __('Partiel') }}</span>
                                            @else
                                                <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-extrabold text-rose-800">{{ __('Impayé') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3.5 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                @if($pStatus !== 'paid')
                                                    <form method="POST" action="{{ route('admin.excursions.participants.pay', $participant) }}" target="_blank" data-refresh-after-payment>
                                                        @csrf
                                                        <input type="hidden" name="print" value="1">
                                                        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-xl bg-[#006A41] px-3 text-xs font-extrabold text-white hover:bg-[#034C3C] cursor-pointer" title="{{ __('Encaisser et Imprimer') }}">
                                                            {{ __('Payer') }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" onclick="window.printThermalReceipt(@js(route('admin.excursions.ticket', ['participant' => $participant, 'autoprint' => 0])))" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-200 bg-white px-3 text-xs font-extrabold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                                        🖨️ {{ __('Imprimer reçu') }}
                                                    </button>
                                                @endif

                                                <button
                                                    type="button"
                                                    onclick="openEditParticipantModal(this)"
                                                    data-id="{{ $participant->id }}"
                                                    data-last-name="{{ $participant->last_name }}"
                                                    data-first-name="{{ $participant->first_name }}"
                                                    data-phone="{{ $participant->phone ?? '' }}"
                                                    data-base-price="{{ $participant->base_price }}"
                                                    data-custom-price="{{ $participant->custom_price ?? '' }}"
                                                    data-discount="{{ $participant->discount ?? 0 }}"
                                                    data-amount-paid="{{ $participant->effective_paid_amount }}"
                                                    data-notes="{{ $participant->notes ?? '' }}"
                                                    class="inline-flex min-h-[44px] items-center gap-1 rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-extrabold text-blue-800 hover:bg-blue-100 cursor-pointer"
                                                    title="{{ __('Modifier les frais / paiement') }}"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>{{ __('Modifier') }}</span>
                                                </button>

                                                <button
                                                    type="button"
                                                    onclick="openDeleteParticipantModal(this)"
                                                    data-id="{{ $participant->id }}"
                                                    data-full-name="{{ trim($participant->last_name . ' ' . $participant->first_name) }}"
                                                    data-paid="{{ $participant->effective_paid_amount }}"
                                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-red-200 bg-red-50 px-2.5 text-red-700 hover:bg-red-100 cursor-pointer"
                                                    title="{{ __('Retirer ce participant') }}"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500 font-medium">{{ __('Aucun participant pour le moment.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Participant Modal (always available, even for retrospective entry on past excursions) -->
    <dialog id="addParticipantModal" class="w-full max-w-md rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm">
        <form method="POST" action="{{ route('admin.excursions.participants.add', $excursion) }}" class="flex flex-col">
            @csrf
            <div class="border-b border-slate-100 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-800">{{ __('Ajouter Participant') }}</h2>
                <button type="button" onclick="document.getElementById('addParticipantModal').close()" class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 text-xl font-bold">×</button>
            </div>

            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Nom') }} *</label>
                    <input type="text" name="last_name" required class="w-full min-h-[44px] rounded-xl border border-slate-200 px-4 py-2 text-sm outline-none focus:border-[#006A41]">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Prénom') }} *</label>
                    <input type="text" name="first_name" required class="w-full min-h-[44px] rounded-xl border border-slate-200 px-4 py-2 text-sm outline-none focus:border-[#006A41]">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Téléphone') }}</label>
                    <input type="text" name="phone" class="w-full min-h-[44px] rounded-xl border border-slate-200 px-4 py-2 text-sm outline-none focus:border-[#006A41]">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Remise (DA)') }}</label>
                        <input type="number" name="discount" min="0" max="{{ $excursion->price }}" value="0" class="w-full min-h-[44px] rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#006A41]">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">{{ __('Montant versé (DA)') }}</label>
                        <input type="number" name="amount_paid" min="0" placeholder="0" class="w-full min-h-[44px] rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#006A41]">
                    </div>
                </div>
                <div class="pt-1">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_paid" value="1" class="h-5 w-5 rounded border-slate-300 text-[#006A41] focus:ring-[#006A41]">
                        <span class="text-sm font-bold text-slate-700">{{ __('A déjà payé la totalité du billet') }}</span>
                    </label>
                </div>
            </div>

            <div class="border-t border-slate-100 bg-slate-50 px-6 py-4 flex justify-end gap-3 rounded-b-2xl">
                <button type="button" onclick="document.getElementById('addParticipantModal').close()" class="min-h-[44px] rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-slate-200">{{ __('Annuler') }}</button>
                <button type="submit" class="min-h-[44px] rounded-xl bg-[#006A41] px-5 text-sm font-bold text-white hover:bg-[#034C3C]">{{ __('Ajouter') }}</button>
            </div>
        </form>
    </dialog>

    <!-- Tactile Modal: Modifier Participant & Frais / Paiement -->
    <div id="editParticipantModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeEditParticipantModal()}">
        <div class="w-full max-w-lg rounded-2xl bg-white p-5 sm:p-6 shadow-2xl" onclick="event.stopPropagation()">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-xl font-black text-slate-900">{{ __('Modifier le participant & les frais') }}</h3>
                <button type="button" onclick="closeEditParticipantModal()" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 text-2xl font-bold cursor-pointer">×</button>
            </div>

            <div class="mb-4 grid grid-cols-3 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-center text-xs">
                <div>
                    <p class="font-bold uppercase text-slate-500">{{ __('Net à payer') }}</p>
                    <p id="ep-expected-preview" class="mt-0.5 text-sm font-black text-slate-900">0 DA</p>
                </div>
                <div>
                    <p class="font-bold uppercase text-slate-500">{{ __('Montant versé') }}</p>
                    <p id="ep-paid-preview" class="mt-0.5 text-sm font-black text-emerald-700">0 DA</p>
                </div>
                <div>
                    <p class="font-bold uppercase text-slate-500">{{ __('Reste à payer') }}</p>
                    <p id="ep-rem-preview" class="mt-0.5 text-sm font-black text-amber-700">0 DA</p>
                </div>
            </div>

            <form id="editParticipantForm" method="POST" action="" class="space-y-4">
                @csrf
                @method('PATCH')

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Nom') }} *</label>
                        <input id="ep_last_name" name="last_name" type="text" required class="w-full min-h-[46px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Prénom') }} *</label>
                        <input id="ep_first_name" name="first_name" type="text" required class="w-full min-h-[46px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3 text-sm font-bold text-slate-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Téléphone') }}</label>
                        <input id="ep_phone" name="phone" type="text" class="w-full min-h-[46px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-800 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Tarif de base (DA)') }}</label>
                        <input id="ep_custom_price" name="custom_price" type="number" min="0" max="100000000" step="1" class="w-full min-h-[46px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3 text-sm font-extrabold text-slate-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Remise (DA)') }} *</label>
                        <input id="ep_discount" name="discount" type="number" min="0" max="100000000" step="1" required class="w-full min-h-[48px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3 text-base font-extrabold text-slate-900 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Montant versé (DA)') }} *</label>
                        <input id="ep_amount_paid" name="amount_paid" type="number" min="0" max="100000000" step="1" required class="w-full min-h-[48px] rounded-xl border-2 border-slate-200 bg-slate-50 px-3 text-base font-extrabold text-emerald-800 focus:bg-white focus:border-[#006A41] outline-none">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-extrabold uppercase text-slate-500">{{ __('Motif de correction / Note') }}</label>
                    <input id="ep_notes" name="notes" type="text" maxlength="255" placeholder="{{ __('Ex: Remise fratrie, remboursement...') }}" class="w-full min-h-[44px] rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:bg-white focus:border-[#006A41] outline-none">
                </div>

                <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeEditParticipantModal()" class="min-h-[48px] rounded-xl border-2 border-slate-200 px-5 text-sm font-extrabold text-slate-700 hover:bg-slate-50 cursor-pointer">{{ __('Annuler') }}</button>
                    <button type="submit" class="min-h-[48px] rounded-xl bg-[#006A41] px-5 text-base font-extrabold text-white hover:bg-[#034C3C] cursor-pointer">{{ __('Enregistrer') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tactile Modal: Retirer Participant -->
    <div id="deleteParticipantModal" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeDeleteParticipantModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <h3 class="text-xl font-black text-slate-900">{{ __('Retirer ce participant ?') }}</h3>
            <p id="del-part-summary" class="mt-2 text-sm font-bold text-slate-700"></p>
            <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900">
                {{ __('Le bilan de l\'excursion et la comptabilité seront mis à jour automatiquement.') }}
            </p>
            <form id="deleteParticipantForm" method="POST" action="" class="mt-5 flex justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeDeleteParticipantModal()" class="min-h-[48px] rounded-xl border-2 border-slate-200 px-5 text-sm font-extrabold text-slate-700 hover:bg-slate-50 cursor-pointer">{{ __('Annuler') }}</button>
                <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Retirer') }}</button>
            </form>
        </div>
    </div>

    @include('admin.excursions.partials.excursion-modals')

    <script>
        (function () {
            const partUpdateTpl = @json($partUpdateTpl);
            const partDeleteTpl = @json($partDeleteTpl);
            const defaultExcPrice = {{ (int) $excursion->price }};

            function updateEpPreview() {
                const rawCustom = document.getElementById('ep_custom_price')?.value;
                const base = rawCustom !== '' ? (parseInt(rawCustom, 10) || 0) : defaultExcPrice;
                const disc = Math.max(0, parseInt(document.getElementById('ep_discount')?.value || '0', 10) || 0);
                const paid = Math.max(0, parseInt(document.getElementById('ep_amount_paid')?.value || '0', 10) || 0);
                const expected = Math.max(0, base - disc);
                const rem = Math.max(0, expected - paid);

                document.getElementById('ep-expected-preview').textContent = expected.toLocaleString() + ' DA';
                document.getElementById('ep-paid-preview').textContent = paid.toLocaleString() + ' DA';
                document.getElementById('ep-rem-preview').textContent = rem.toLocaleString() + ' DA';
            }

            ['ep_custom_price', 'ep_discount', 'ep_amount_paid'].forEach((id) => {
                document.getElementById(id)?.addEventListener('input', updateEpPreview);
            });

            window.openEditParticipantModal = function (btn) {
                const id = btn.getAttribute('data-id');
                document.getElementById('editParticipantForm').action = partUpdateTpl.replace('__ID__', id);
                document.getElementById('ep_last_name').value = btn.getAttribute('data-last-name') || '';
                document.getElementById('ep_first_name').value = btn.getAttribute('data-first-name') || '';
                document.getElementById('ep_phone').value = btn.getAttribute('data-phone') || '';
                document.getElementById('ep_custom_price').value = btn.getAttribute('data-base-price') || defaultExcPrice;
                document.getElementById('ep_discount').value = btn.getAttribute('data-discount') || '0';
                document.getElementById('ep_amount_paid').value = btn.getAttribute('data-amount-paid') || '0';
                document.getElementById('ep_notes').value = btn.getAttribute('data-notes') || '';

                updateEpPreview();
                const modal = document.getElementById('editParticipantModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            window.closeEditParticipantModal = function () {
                const modal = document.getElementById('editParticipantModal');
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            window.openDeleteParticipantModal = function (btn) {
                const id = btn.getAttribute('data-id');
                const fullName = btn.getAttribute('data-full-name') || '';
                const paid = parseInt(btn.getAttribute('data-paid') || '0', 10) || 0;

                document.getElementById('deleteParticipantForm').action = partDeleteTpl.replace('__ID__', id);
                document.getElementById('del-part-summary').textContent = `${fullName} — ${paid.toLocaleString()} DA`;

                const modal = document.getElementById('deleteParticipantModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            window.closeDeleteParticipantModal = function () {
                const modal = document.getElementById('deleteParticipantModal');
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.querySelectorAll('form[data-refresh-after-payment]').forEach((form) => {
                form.addEventListener('submit', () => {
                    setTimeout(() => window.location.reload(), 1000);
                });
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    window.closeEditParticipantModal();
                    window.closeDeleteParticipantModal();
                }
            });
        })();
    </script>
</x-layouts.admin>
