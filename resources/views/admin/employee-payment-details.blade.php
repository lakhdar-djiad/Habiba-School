<x-layouts.admin :title="__('Détails du Paiement Enseignant')" :user="auth()->user()">
    <div class="mx-auto w-full max-w-4xl space-y-8">
        {{-- Header Section --}}
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="mb-8 flex flex-col gap-5">
            {{-- Tactile Back Button + Breadcrumb --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a
                    href="{{ route('admin.employee-payments.index') }}"
                    class="inline-flex min-h-[46px] items-center gap-2 rounded-xl border-2 border-zinc-200 bg-white px-4 text-sm font-extrabold text-zinc-800 shadow-xs hover:bg-zinc-50 active:scale-[0.98]"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="{{ app()->getLocale() === 'ar' ? 'M9 5l7 7-7 7' : 'M15 19l-7-7 7-7' }}"/></svg>
                    <span>{{ __('Précédent / Retour') }}</span>
                </a>

                <div class="flex items-center gap-2 text-sm">
                    <a href="{{ route('admin.employee-payments.index') }}" class="text-emerald-700 hover:text-emerald-800 font-medium">
                        {{ __('Paiements Enseignants') }}
                    </a>
                    <span style="color: #3F4941;">/</span>
                    <span style="color: #3F4941;">{{ $employee->name }}</span>
                </div>
            </div>

            {{-- Left: Title & Badge --}}
            <div class="flex flex-col gap-3">
                {{-- Role Badge --}}
                <div 
                    class="inline-flex w-fit items-center gap-2 rounded-full px-3 py-1 bg-emerald-100 text-emerald-800 border border-emerald-200"
                >
                    <span class="text-xs font-bold uppercase tracking-wider">
                        {{ __('Enseignant') }}
                    </span>
                </div>

                {{-- Title --}}
                <h1 class="font-inter text-4xl font-extrabold text-zinc-900">
                    {{ $employee->name }}
                </h1>
                <p class="text-base font-medium text-zinc-500">
                    {{ $employee->email }} {{ $employee->phone ? '• '.$employee->phone : '' }}
                </p>
            </div>
        </div>

        {{-- Financial Breakdown Summary Cards --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border p-5 bg-white shadow-xs">
                <p class="text-xs font-bold uppercase text-zinc-500">Séances Élèves Présentes</p>
                <p class="mt-2 text-3xl font-black text-zinc-800">{{ $paymentData['total_sessions'] ?? 0 }}</p>
                <p class="mt-2 text-xs text-zinc-400">Total présences validées</p>
            </article>

            <article class="rounded-2xl border p-5 bg-white shadow-xs">
                <p class="text-xs font-bold uppercase text-zinc-500">Revenu Global Généré</p>
                <p class="mt-2 text-3xl font-extrabold text-zinc-800">{{ number_format($paymentData['total_revenue'] ?? 0) }} DA</p>
                <p class="mt-2 text-xs text-zinc-400">Présences × Prix par séance</p>
            </article>

            <article class="rounded-2xl border p-5 bg-white shadow-xs">
                <p class="text-xs font-bold uppercase text-zinc-500">Pourcentage Enseignant</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-600">{{ $paymentData['commission_percentage'] ?? 50 }}%</p>
                <p class="mt-2 text-xs text-zinc-400">Taux de commission appliqué</p>
            </article>

            <article class="rounded-2xl border p-5 bg-white shadow-xs">
                <p class="text-xs font-bold uppercase text-zinc-500">Part Professeur Calculée</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-800">{{ number_format($paymentData['expected_salary'], 0, ',', ' ') }} DA</p>
                <p class="mt-2 text-xs text-zinc-400">Revenu généré × Commission %</p>
            </article>
        </section>

        <section class="grid gap-4 sm:grid-cols-2">
            <article class="rounded-2xl border p-5 bg-white shadow-xs">
                <p class="text-sm font-semibold text-zinc-600">Montant Déjà Versé</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-600">{{ number_format($paymentData['amount_paid'], 0, ',', ' ') }} DA</p>
                <p class="mt-3 text-xs text-zinc-400">Historique des règlements effectués</p>
            </article>

            <article class="rounded-2xl border p-5 bg-white shadow-xs">
                <p class="text-sm font-semibold text-zinc-600">{{ __('Reste à Payer') }}</p>
                <p class="mt-2 text-3xl font-extrabold text-amber-700">{{ number_format($paymentData['remaining'], 0, ',', ' ') }} DA</p>
                <p class="mt-3 text-xs text-zinc-400">Solde dû restant</p>
            </article>
        </section>

        {{-- Details Section --}}
        <section class="overflow-hidden rounded-2xl border p-6 bg-white shadow-xs">
            <h2 class="mb-6 text-xl font-bold text-zinc-800">Informations & Notes de Paiement</h2>
            
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-zinc-600">{{ __('Email') }}</label>
                    <p class="mt-1 text-base text-zinc-800 font-medium">{{ $employee->email }}</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-zinc-600">{{ __('Téléphone') }}</label>
                    <p class="mt-1 text-base text-zinc-800 font-medium">{{ $employee->phone ?? '-' }}</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-zinc-600">Notes / Remarques</label>
                    <p class="mt-1 text-base text-zinc-800">{{ $paymentData['notes'] ?? 'Aucune note' }}</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-zinc-600">Dernière mise à jour</label>
                    <p class="mt-1 text-base text-zinc-800">
                        {{ $paymentData['updated_at']?->format('d/m/Y H:i') ?? '-' }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Historique des règlements (Modifier / Supprimer / Réimprimer) --}}
        @if(isset($paymentsHistory))
            <section class="overflow-hidden rounded-2xl border bg-white p-6 shadow-xs">
                <h2 class="mb-4 text-xl font-bold text-zinc-800">{{ __('Historique des Règlements') }} ({{ $paymentsHistory->count() }})</h2>

                @if($paymentsHistory->isEmpty())
                    <p class="py-6 text-center text-sm text-zinc-400">{{ __('Aucun versement enregistré.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-zinc-50 text-zinc-500 border-b border-zinc-200">
                                <tr>
                                    <th class="px-3 py-3 text-left font-bold">{{ __('Reçu / Date') }}</th>
                                    <th class="px-3 py-3 text-right font-bold">{{ __('Montant versé') }}</th>
                                    <th class="px-3 py-3 text-left font-bold">{{ __('Note') }}</th>
                                    <th class="px-3 py-3 text-right font-bold">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach($paymentsHistory as $payout)
                                    <tr class="hover:bg-zinc-50/70">
                                        <td class="px-3 py-3 whitespace-nowrap">
                                            <p class="font-bold text-zinc-800">REC-EMP-{{ str_pad((string) $payout->id, 5, '0', STR_PAD_LEFT) }}</p>
                                            <p class="text-xs text-zinc-500">{{ $payout->created_at?->format('d/m/Y H:i') ?? '-' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-right font-black text-emerald-700 whitespace-nowrap">
                                            {{ number_format($payout->amount_paid) }} DA
                                        </td>
                                        <td class="px-3 py-3 text-xs text-zinc-600">
                                            {{ $payout->notes ?: '-' }}
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    onclick="window.printThermalReceipt(@js(route('admin.employee-payments.ticket', ['employeePayment' => $payout, 'autoprint' => 0])))"
                                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-xs font-bold text-zinc-700 hover:bg-zinc-100 cursor-pointer"
                                                >
                                                    🖨️ {{ __('Imprimer reçu') }}
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="openEditEmployeePaymentModal(this)"
                                                    data-id="{{ $payout->id }}"
                                                    data-amount="{{ $payout->amount_paid }}"
                                                    data-notes="{{ $payout->notes ?? '' }}"
                                                    class="inline-flex min-h-[44px] items-center gap-1 rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-bold text-blue-800 hover:bg-blue-100 cursor-pointer"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>{{ __('Modifier') }}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="openDeleteEmployeePaymentModal(this)"
                                                    data-id="{{ $payout->id }}"
                                                    data-teacher="{{ $employee->name }}"
                                                    data-amount="{{ $payout->amount_paid }}"
                                                    data-date="{{ $payout->created_at?->format('d/m/Y') ?? '' }}"
                                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 hover:bg-red-100 cursor-pointer"
                                                    title="{{ __('Supprimer') }}"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
            @include('admin.partials.employee-payment-modals')
        @endif

        {{-- Actions Section --}}
        <section class="flex flex-wrap gap-3">
            <a 
                href="{{ route('admin.employee-payment.receipt-pdf', $employee) }}" 
                target="_blank"
                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-white bg-[#006A41] hover:bg-[#034C3C] transition" 
            >
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>
                </svg>
                Télécharger le Reçu (PDF)
            </a>

            <a 
                href="{{ route('admin.employee-payments.index') }}" 
                class="inline-flex min-h-[46px] items-center gap-2 rounded-xl border-2 border-zinc-200 bg-white px-4 py-2 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50" 
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="{{ app()->getLocale() === 'ar' ? 'M9 5l7 7-7 7' : 'M15 19l-7-7 7-7' }}"/></svg>
                <span>{{ __('Précédent / Retour') }}</span>
            </a>
        </section>
    </div>
</x-layouts.admin>
