<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Sport;
use App\Services\CourtAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourtCatalogController extends Controller
{
    /**
     * Display a listing of active courts with filters.
     */
    public function index(Request $request): View
    {
        $sports = Sport::where('is_active', true)->get();

        $query = Court::query()
            ->where('is_active', true)
            ->whereHas('venue', function ($q) {
                $q->where('validation_status', 'APPROVED');
            })
            ->with(['venue', 'sport']);

        if ($request->filled('sport_id')) {
            $query->where('sport_id', $request->query('sport_id'));
        }

        if ($request->filled('city')) {
            $query->whereHas('venue', function ($q) use ($request) {
                $q->where('city', 'like', '%' . $request->query('city') . '%');
            });
        }

        $courts = $query->paginate(9)->withQueryString();

        return view('courts.index', [
            'courts' => $courts,
            'sports' => $sports,
            'selectedSportId' => $request->query('sport_id'),
            'selectedCity' => $request->query('city'),
        ]);
    }

    /**
     * Show court details and interactive schedule booking.
     */
    public function show(Request $request, Court $court, CourtAvailabilityService $availabilityService): View
    {
        $court->loadMissing(['venue', 'sport']);

        $user = $request->user();
        $isAdminOrOwner = $user && (
            $user->role === 'SUPER_ADMIN' ||
            ($user->role === 'VENUE_OWNER' && (int) $court->venue?->owner_id === (int) $user->id)
        );

        if (! $isAdminOrOwner && (! $court->is_active || $court->venue?->validation_status !== 'APPROVED')) {
            abort(404, 'Lapangan tidak tersedia.');
        }

        $selectedDate = $request->query('date', Carbon::today()->toDateString());

        // Ensure date cannot be in the past
        if (Carbon::parse($selectedDate)->startOfDay()->isPast() && ! Carbon::parse($selectedDate)->isToday()) {
            $selectedDate = Carbon::today()->toDateString();
        }

        $slots = $availabilityService->getAvailableSlots($court, $selectedDate);

        return view('courts.show', [
            'court' => $court,
            'selectedDate' => $selectedDate,
            'slots' => $slots,
        ]);
    }
}
