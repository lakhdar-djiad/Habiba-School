<?php

namespace App\Http\Controllers;

use App\Models\Excursion;
use App\Models\ExcursionParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminExcursionController extends Controller
{
    public function index(): View
    {
        $excursions = Excursion::query()
            ->with('participants')
            ->withCount('participants')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $totalProfit = (int) $excursions->sum('net_profit');
        $today = now()->startOfDay();

        $upcomingExcursions = $excursions->filter(fn (Excursion $e): bool => $e->date && $e->date->gte($today))->values();
        $pastExcursions = $excursions->filter(fn (Excursion $e): bool => ! $e->date || $e->date->lt($today))->values();

        return view('admin.excursions.index', compact('upcomingExcursions', 'pastExcursions', 'totalProfit'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        Excursion::create($validated);

        return redirect()
            ->route('admin.excursions.index')
            ->with('success', __('Excursion créée avec succès.'));
    }

    public function show(Excursion $excursion): View
    {
        $excursion->load(['participants' => fn ($q) => $q->orderBy('last_name')->orderBy('first_name')]);

        return view('admin.excursions.show', compact('excursion'));
    }

    public function update(Request $request, Excursion $excursion): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'details' => ['nullable', 'string', 'max:2000'],
            'price_mode' => ['nullable', Rule::in(['new_only', 'recalculate_all'])],
        ]);

        $priceMode = $validated['price_mode'] ?? 'new_only';
        $newPrice = (int) $validated['price'];

        DB::transaction(function () use ($excursion, $validated, $priceMode, $newPrice): void {
            /** @var Excursion $locked */
            $locked = Excursion::query()->lockForUpdate()->findOrFail($excursion->id);
            $oldPrice = (int) $locked->price;

            if ($oldPrice !== $newPrice) {
                $participants = ExcursionParticipant::query()
                    ->where('excursion_id', $locked->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($participants as $participant) {
                    $participant->setRelation('excursion', $locked);
                    $currentPaid = $participant->effective_paid_amount;

                    if ($priceMode === 'recalculate_all') {
                        $discount = min(max(0, (int) $participant->discount), $newPrice);
                        $expected = max(0, $newPrice - $discount);
                        $isPaid = $expected === 0 ? $participant->is_paid : ($currentPaid >= $expected);

                        $participant->update([
                            'custom_price' => null,
                            'discount' => $discount,
                            'amount_paid' => $currentPaid,
                            'is_paid' => $isPaid,
                            'paid_at' => $currentPaid > 0 ? ($participant->paid_at ?? now()) : null,
                        ]);
                    } else {
                        // Conserver le tarif existant pour les inscrits déjà enregistrés
                        $participant->update([
                            'custom_price' => $participant->custom_price ?? $oldPrice,
                            'amount_paid' => $participant->amount_paid ?? $currentPaid,
                        ]);
                    }
                }
            }

            $locked->update([
                'name' => $validated['name'],
                'destination' => $validated['destination'],
                'date' => $validated['date'],
                'price' => $newPrice,
                'details' => $validated['details'] ?? null,
            ]);
        });

        return redirect()->back()->with('success', __('Excursion mise à jour avec succès.'));
    }

    public function destroy(Excursion $excursion): RedirectResponse
    {
        DB::transaction(function () use ($excursion): void {
            /** @var Excursion $locked */
            $locked = Excursion::query()->lockForUpdate()->findOrFail($excursion->id);

            // Suppression explicite des inscriptions liées avant l'excursion (zéro risque FK / orphelins)
            ExcursionParticipant::query()->where('excursion_id', $locked->id)->delete();
            $locked->delete();
        });

        return redirect()
            ->route('admin.excursions.index')
            ->with('success', __('Excursion et inscriptions liées supprimées avec succès.'));
    }

    public function updateExpenses(Request $request, Excursion $excursion): RedirectResponse
    {
        $validated = $request->validate([
            'bus_expense' => ['required', 'integer', 'min:0', 'max:100000000'],
            'insurance_expense' => ['required', 'integer', 'min:0', 'max:100000000'],
            'other_expenses' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        DB::transaction(function () use ($excursion, $validated): void {
            $locked = Excursion::query()->lockForUpdate()->findOrFail($excursion->id);
            $locked->update($validated);
        });

        return redirect()->back()->with('success', __('Dépenses mises à jour.'));
    }

    public function addParticipant(Request $request, Excursion $excursion): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'is_paid' => ['nullable', 'boolean'],
            'amount_paid' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $discount = (int) ($validated['discount'] ?? 0);
        if ($discount > (int) $excursion->price) {
            throw ValidationException::withMessages([
                'discount' => __('La remise ne peut pas dépasser le prix du billet.'),
            ]);
        }

        $expectedFee = max(0, (int) $excursion->price - $discount);
        $isPaidChecked = (bool) ($validated['is_paid'] ?? false);
        $amountPaid = isset($validated['amount_paid']) && $validated['amount_paid'] !== ''
            ? (int) $validated['amount_paid']
            : ($isPaidChecked ? $expectedFee : 0);

        $isPaid = $expectedFee === 0 ? $isPaidChecked : ($amountPaid >= $expectedFee);

        DB::transaction(function () use ($excursion, $validated, $discount, $amountPaid, $isPaid): void {
            $excursion->participants()->create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'] ?? null,
                'discount' => $discount,
                'amount_paid' => $amountPaid,
                'is_paid' => $isPaid,
                'paid_at' => ($amountPaid > 0 || $isPaid) ? now() : null,
                'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
            ]);
        });

        return redirect()->back()->with('success', __('Participant ajouté.'));
    }

    public function updateParticipant(Request $request, ExcursionParticipant $participant): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'custom_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'discount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'amount_paid' => ['required', 'integer', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($participant, $validated): void {
            /** @var ExcursionParticipant $locked */
            $locked = ExcursionParticipant::query()->with('excursion')->lockForUpdate()->findOrFail($participant->id);

            $excursionPrice = (int) ($locked->excursion?->price ?? 0);
            $customPrice = isset($validated['custom_price']) && $validated['custom_price'] !== ''
                ? (int) $validated['custom_price']
                : null;
            $basePrice = $customPrice ?? $excursionPrice;
            $discount = (int) $validated['discount'];

            if ($discount > $basePrice) {
                throw ValidationException::withMessages([
                    'discount' => __('La remise ne peut pas dépasser le tarif de base (:price DA).', ['price' => number_format($basePrice)]),
                ]);
            }

            $expectedFee = max(0, $basePrice - $discount);
            $amountPaid = (int) $validated['amount_paid'];
            $isPaid = $expectedFee === 0 ? true : ($amountPaid >= $expectedFee);

            $locked->update([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'] ?? null,
                'custom_price' => ($customPrice !== null && $customPrice !== $excursionPrice) ? $customPrice : null,
                'discount' => $discount,
                'amount_paid' => $amountPaid,
                'is_paid' => $isPaid,
                'paid_at' => $amountPaid > 0 ? ($locked->paid_at ?? now()) : null,
                'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
            ]);
        });

        return redirect()->back()->with('success', __('Participant et paiement mis à jour avec succès.'));
    }

    public function togglePayment(Request $request, ExcursionParticipant $participant): RedirectResponse
    {
        DB::transaction(function () use ($participant): void {
            /** @var ExcursionParticipant $locked */
            $locked = ExcursionParticipant::query()->with('excursion')->lockForUpdate()->findOrFail($participant->id);
            $locked->update([
                'amount_paid' => $locked->expected_fee,
                'is_paid' => true,
                'paid_at' => now(),
            ]);
        });

        if ($request->has('print')) {
            return redirect()->route('admin.excursions.ticket', $participant);
        }

        return redirect()->back()->with('success', __('Paiement enregistré.'));
    }

    public function removeParticipant(ExcursionParticipant $participant): RedirectResponse
    {
        DB::transaction(function () use ($participant): void {
            ExcursionParticipant::query()->lockForUpdate()->findOrFail($participant->id)->delete();
        });

        return redirect()->back()->with('success', __('Participant retiré.'));
    }

    public function ticket(ExcursionParticipant $participant): View
    {
        $participant->load('excursion');

        return view('admin.excursions.receipt-thermal', compact('participant'));
    }
}
