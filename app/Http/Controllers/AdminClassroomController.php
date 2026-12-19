<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $rooms = Room::query()
            ->withCount('schedules')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.classrooms', [
            'rooms' => $rooms,
            'search' => $search,
            'totalClassrooms' => Room::query()->count(),
            'activeClassrooms' => Room::query()->whereHas('schedules')->count(),
            'unusedClassrooms' => Room::query()->whereDoesntHave('schedules')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:rooms,name'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        Room::query()->create([
            'name' => $validated['name'],
            'location' => null,
            'capacity' => isset($validated['capacity']) ? (int) $validated['capacity'] : 30,
        ]);

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', __('Salle ajoutée avec succès.'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:rooms,name,'.$room->id],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $room->update([
            'name' => $validated['name'],
            'location' => null,
            'capacity' => isset($validated['capacity']) ? (int) $validated['capacity'] : $room->capacity,
        ]);

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', __('Salle mise à jour avec succès.'));
    }

    public function destroy(Room $room): RedirectResponse
    {
        $schedulesCount = $room->schedules()->count();

        if ($schedulesCount > 0) {
            return redirect()
                ->route('admin.classrooms.index')
                ->with('error', __('Impossible de supprimer cette salle : elle est utilisée par :count créneau(x) d\'emploi du temps.', ['count' => $schedulesCount]));
        }

        $room->delete();

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', __('Salle supprimée avec succès.'));
    }
}
