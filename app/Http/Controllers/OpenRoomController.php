<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\OpenRoom;
use App\Models\RoomMember;
use App\Models\Sport;
use App\Models\SportSkillLevel;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OpenRoomController extends Controller
{
    /**
     * Discovery feed of active Open Rooms with remaining slots > 0 on upcoming PAID bookings.
     */
    public function index(Request $request): View
    {
        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $skillLevels = SportSkillLevel::query()
            ->with('sport')
            ->orderBy('sport_id')
            ->orderBy('level_order')
            ->get();

        $sportId = $request->query('sport_id');
        $city = trim((string) $request->query('city', ''));
        $skillTargetId = $request->query('skill_target_id');

        $now = Carbon::now();
        $todayStr = $now->toDateString();
        $timeStr = $now->format('H:i:s');

        $query = OpenRoom::query()
            ->where('status', 'OPEN')
            ->whereHas('booking', function ($bookingQuery) use ($todayStr, $timeStr, $now) {
                $bookingQuery->whereIn('status', ['PAID', 'CONFIRMED', 'paid', 'confirmed'])
                    ->where(function ($scheduleQuery) use ($todayStr, $timeStr, $now) {
                        $scheduleQuery->where(function ($q) use ($todayStr, $timeStr) {
                            $q->whereNotNull('booking_date')
                                ->where(function ($dateQ) use ($todayStr, $timeStr) {
                                    $dateQ->whereDate('booking_date', '>', $todayStr)
                                        ->orWhere(function ($sameDayQ) use ($todayStr, $timeStr) {
                                            $sameDayQ->whereDate('booking_date', '=', $todayStr)
                                                ->where(function ($timeQ) use ($timeStr) {
                                                    $timeQ->whereNull('start_time')
                                                        ->orWhere('start_time', '>', $timeStr);
                                                });
                                        });
                                });
                        })->orWhere(function ($q) use ($now) {
                            $q->whereNull('booking_date')
                                ->whereHas('slot', function ($slotQ) use ($now) {
                                    $slotQ->where('start_at', '>', $now);
                                });
                        });
                    });
            })
            ->with([
                'booking.user',
                'booking.court.venue',
                'booking.court.sport',
                'booking.slot.court.venue',
                'booking.slot.court.sport',
                'skillTarget',
            ])
            ->withCount('members')
            ->latest('created_at');

        if ($sportId !== null && $sportId !== '') {
            $query->whereHas('booking', function ($bookingQuery) use ($sportId) {
                $bookingQuery->whereHas('court', fn ($q) => $q->where('sport_id', $sportId))
                    ->orWhereHas('slot.court', fn ($q) => $q->where('sport_id', $sportId));
            });
        }

        if ($city !== '') {
            $query->whereHas('booking', function ($bookingQuery) use ($city) {
                $bookingQuery->whereHas('court.venue', fn ($q) => $q->where('city', 'like', '%' . $city . '%'))
                    ->orWhereHas('slot.court.venue', fn ($q) => $q->where('city', 'like', '%' . $city . '%'));
            });
        }

        if ($skillTargetId !== null && $skillTargetId !== '') {
            $query->where('skill_target_id', $skillTargetId);
        }

        $filteredRooms = $query->get()
            ->filter(fn (OpenRoom $room) => $room->getRemainingSlots() > 0)
            ->values();

        $perPage = 9;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $rooms = new LengthAwarePaginator(
            $filteredRooms->forPage($currentPage, $perPage)->values(),
            $filteredRooms->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('rooms.index', [
            'rooms' => $rooms,
            'sports' => $sports,
            'skillLevels' => $skillLevels,
            'selectedSportId' => $sportId,
            'selectedCity' => $city,
            'selectedSkillTargetId' => $skillTargetId,
        ]);
    }

    /**
     * Show the Open Room creation form for a PAID upcoming booking.
     */
    public function create(Request $request, Booking $booking): View|RedirectResponse
    {
        if ((int) $booking->user_id !== (int) $request->user()->id) {
            abort(403, 'Hanya pemilik pemesanan yang dapat membuka Open Room.');
        }

        if ($booking->openRoom()->exists()) {
            return redirect()
                ->route('rooms.show', $booking->openRoom)
                ->with('info', 'Open Room untuk pemesanan ini sudah dibuat.');
        }

        if (! $booking->canOpenRoom() || ! $this->isUpcomingBooking($booking)) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', 'Open Room hanya dapat dibuat untuk pemesanan berstatus lunas (PAID) dengan jadwal yang akan datang.');
        }

        $booking->loadMissing([
            'court.venue',
            'court.sport',
            'slot.court.venue',
            'slot.court.sport',
        ]);

        $court = $booking->court ?? $booking->slot?->court;
        $sport = $court?->sport;
        $skillLevels = $sport
            ? $sport->skillLevels()->orderBy('level_order')->get()
            : collect();

        return view('rooms.create', [
            'booking' => $booking,
            'court' => $court,
            'sport' => $sport,
            'skillLevels' => $skillLevels,
        ]);
    }

    /**
     * Store a newly created Open Room and add the organizer to RoomMember.
     */
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        if ((int) $booking->user_id !== (int) $request->user()->id) {
            abort(403, 'Hanya pemilik pemesanan yang dapat membuka Open Room.');
        }

        if (! $booking->canOpenRoom() || ! $this->isUpcomingBooking($booking)) {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', 'Pemesanan ini tidak memenuhi syarat untuk membuka Open Room.');
        }

        $booking->loadMissing(['court.sport', 'slot.court.sport']);
        $sportId = ($booking->court ?? $booking->slot?->court)?->sport_id;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:FUN,FUN_MATCH,TOURNAMENT'],
            'additional_players' => ['required', 'integer', 'min:1', 'max:50'],
            'fee_per_person' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'skill_target_id' => ['nullable', 'integer', 'exists:sport_skill_levels,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'title.required' => 'Judul Open Room wajib diisi.',
            'type.required' => 'Tipe permainan wajib dipilih.',
            'additional_players.required' => 'Kebutuhan pemain tambahan wajib diisi.',
            'additional_players.min' => 'Minimal membutuhkan 1 pemain tambahan.',
        ]);

        if (! empty($validated['skill_target_id']) && $sportId) {
            $skillBelongsToSport = SportSkillLevel::query()
                ->where('id', $validated['skill_target_id'])
                ->where('sport_id', $sportId)
                ->exists();

            if (! $skillBelongsToSport) {
                return back()
                    ->withInput()
                    ->withErrors(['skill_target_id' => 'Target skill level tidak sesuai dengan cabang olahraga lapangan.']);
            }
        }

        $normalizedType = $validated['type'] === 'FUN_MATCH' ? 'FUN' : $validated['type'];
        $totalQuota = (int) $validated['additional_players'] + 1;

        $room = DB::transaction(function () use ($booking, $validated, $normalizedType, $totalQuota, $request) {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedBooking->canOpenRoom()) {
                abort(409, 'Open Room untuk pemesanan ini sudah ada atau pemesanan tidak valid.');
            }

            $openRoom = OpenRoom::query()->create([
                'booking_id' => $lockedBooking->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'type' => $normalizedType,
                'quota' => $totalQuota,
                'fee_per_person' => $validated['fee_per_person'] ?? 0,
                'skill_target_id' => $validated['skill_target_id'] ?? null,
                'status' => 'OPEN',
            ]);

            RoomMember::query()->create([
                'room_id' => $openRoom->id,
                'user_id' => $request->user()->id,
                'joined_at' => Carbon::now(),
            ]);

            return $openRoom;
        });

        return redirect()
            ->route('rooms.show', $room)
            ->with('success', 'Open Room berhasil dibuat! Pemain lain sekarang dapat menemukan sesi Anda.');
    }

    /**
     * Preview an Open Room with session details, cost-sharing info, and player roster.
     */
    public function show(Request $request, OpenRoom $room): View
    {
        $room->loadMissing([
            'booking.user',
            'booking.court.venue',
            'booking.court.sport',
            'booking.slot.court.venue',
            'booking.slot.court.sport',
            'skillTarget',
            'members.user.sportProfiles.skillLevel',
        ]);

        $booking = $room->booking;
        $court = $booking?->court ?? $booking?->slot?->court;
        $sport = $court?->sport;
        $venue = $court?->venue;

        $remainingSlots = $room->getRemainingSlots();
        $isOrganizer = (int) $booking?->user_id === (int) $request->user()->id;
        $isMember = $room->members->contains('user_id', $request->user()->id);

        return view('rooms.show', [
            'room' => $room,
            'booking' => $booking,
            'court' => $court,
            'sport' => $sport,
            'venue' => $venue,
            'remainingSlots' => $remainingSlots,
            'isOrganizer' => $isOrganizer,
            'isMember' => $isMember,
        ]);
    }

    /**
     * Check whether the booking schedule is still in the future.
     */
    private function isUpcomingBooking(Booking $booking): bool
    {
        $now = Carbon::now();

        if ($booking->booking_date) {
            $dateStr = $booking->booking_date->toDateString();
            $timeStr = $booking->start_time ? substr((string) $booking->start_time, 0, 8) : '23:59:59';

            return Carbon::parse($dateStr . ' ' . $timeStr)->isFuture();
        }

        if ($booking->slot && $booking->slot->start_at) {
            return Carbon::parse($booking->slot->start_at)->isFuture();
        }

        return false;
    }
}
