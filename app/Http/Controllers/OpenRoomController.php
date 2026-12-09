<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\JoinRequest;
use App\Models\OpenRoom;
use App\Models\RoomMember;
use App\Models\Sport;
use App\Models\SportSkillLevel;
use App\Models\UserSportProfile;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OpenRoomController extends Controller
{
    /**
     * Discovery feed of active Open Rooms with rich filters, sorting, and user membership context.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $skillLevels = SportSkillLevel::query()
            ->with('sport')
            ->orderBy('sport_id')
            ->orderBy('level_order')
            ->get();

        $cities = Venue::query()
            ->where('validation_status', 'APPROVED')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $scope = (string) $request->query('scope', 'available');
        if (! in_array($scope, ['available', 'joined', 'requested'], true)) {
            $scope = 'available';
        }

        $search = trim((string) $request->query('q', ''));
        $sportId = $request->query('sport_id');
        $city = trim((string) $request->query('city', ''));
        $skillTargetId = $request->query('skill_target_id');
        $type = strtoupper(trim((string) $request->query('type', '')));
        if ($type === 'FUN_MATCH') {
            $type = 'FUN';
        }
        if (! in_array($type, ['FUN', 'TOURNAMENT'], true)) {
            $type = '';
        }

        $date = trim((string) $request->query('date', ''));
        $validDate = null;
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            try {
                $validDate = Carbon::createFromFormat('Y-m-d', $date)->toDateString();
            } catch (\Throwable) {
                $validDate = null;
            }
        }

        $sort = (string) $request->query('sort', 'latest');
        if (! in_array($sort, ['latest', 'nearest', 'cheapest', 'most_slots'], true)) {
            $sort = 'latest';
        }

        $now = Carbon::now();
        $todayStr = $now->toDateString();
        $timeStr = $now->format('H:i:s');

        $query = OpenRoom::query()
            ->with([
                'booking.user',
                'booking.court.venue',
                'booking.court.sport',
                'booking.slot.court.venue',
                'booking.slot.court.sport',
                'skillTarget',
            ])
            ->withCount('members');

        if ($scope === 'joined') {
            $query->where(function ($memberScope) use ($user) {
                $memberScope->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('booking', fn ($q) => $q->where('user_id', $user->id));
            });
        } elseif ($scope === 'requested') {
            $query->whereHas('joinRequests', fn ($q) => $q->where('user_id', $user->id));
        } else {
            $query->where('status', 'OPEN')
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
                });
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($searchQ) use ($like) {
                $searchQ->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('booking', function ($bookingQ) use ($like) {
                        $bookingQ->whereHas('court', fn ($q) => $q->where('name', 'like', $like))
                            ->orWhereHas('court.venue', fn ($q) => $q->where('name', 'like', $like)->orWhere('city', 'like', $like))
                            ->orWhereHas('slot.court', fn ($q) => $q->where('name', 'like', $like))
                            ->orWhereHas('slot.court.venue', fn ($q) => $q->where('name', 'like', $like)->orWhere('city', 'like', $like));
                    });
            });
        }

        if ($sportId !== null && $sportId !== '') {
            $query->whereHas('booking', function ($bookingQuery) use ($sportId) {
                $bookingQuery->whereHas('court', fn ($q) => $q->where('sport_id', $sportId))
                    ->orWhereHas('slot.court', fn ($q) => $q->where('sport_id', $sportId));
            });
        }

        if ($city !== '') {
            $query->whereHas('booking', function ($bookingQuery) use ($city) {
                $bookingQuery->whereHas('court.venue', fn ($q) => $q->where('city', 'like', '%'.$city.'%'))
                    ->orWhereHas('slot.court.venue', fn ($q) => $q->where('city', 'like', '%'.$city.'%'));
            });
        }

        if ($skillTargetId !== null && $skillTargetId !== '') {
            $query->where('skill_target_id', $skillTargetId);
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($validDate !== null) {
            $query->whereHas('booking', function ($bookingQuery) use ($validDate) {
                $bookingQuery->whereDate('booking_date', $validDate)
                    ->orWhere(function ($q) use ($validDate) {
                        $q->whereNull('booking_date')
                            ->whereHas('slot', fn ($sq) => $sq->whereDate('start_at', $validDate));
                    });
            });
        }

        $filteredRooms = $query->latest('created_at')->get();

        if ($scope === 'available') {
            $filteredRooms = $filteredRooms
                ->filter(fn (OpenRoom $room) => $room->getRemainingSlots() > 0)
                ->values();
        }

        $filteredRooms = match ($sort) {
            'nearest' => $filteredRooms->sortBy(fn (OpenRoom $room) => $room->getPlayStartAt()?->timestamp ?? PHP_INT_MAX)->values(),
            'cheapest' => $filteredRooms->sortBy(fn (OpenRoom $room) => (float) $room->fee_per_person)->values(),
            'most_slots' => $filteredRooms->sortByDesc(fn (OpenRoom $room) => $room->getRemainingSlots())->values(),
            default => $filteredRooms->sortByDesc(fn (OpenRoom $room) => $room->created_at?->timestamp ?? 0)->values(),
        };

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

        $userJoinedRoomIds = RoomMember::query()
            ->where('user_id', $user->id)
            ->pluck('room_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $userJoinRequestsByRoom = JoinRequest::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('room_id');

        $joinedCount = OpenRoom::query()
            ->where(function ($memberScope) use ($user) {
                $memberScope->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('booking', fn ($q) => $q->where('user_id', $user->id));
            })
            ->count();

        $requestedCount = $userJoinRequestsByRoom->count();

        return view('rooms.index', [
            'rooms' => $rooms,
            'sports' => $sports,
            'skillLevels' => $skillLevels,
            'cities' => $cities,
            'selectedScope' => $scope,
            'selectedSearch' => $search,
            'selectedSportId' => $sportId,
            'selectedCity' => $city,
            'selectedSkillTargetId' => $skillTargetId,
            'selectedType' => $type,
            'selectedDate' => $validDate ?? '',
            'selectedSort' => $sort,
            'userJoinedRoomIds' => $userJoinedRoomIds,
            'userJoinRequestsByRoom' => $userJoinRequestsByRoom,
            'joinedCount' => $joinedCount,
            'requestedCount' => $requestedCount,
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
     * Preview an Open Room with session details, cost-sharing info, player roster, skill check, join request status, and chat preview.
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
            'members.user.sportProfiles.sport',
        ]);

        $user = $request->user();
        $booking = $room->booking;
        $court = $booking?->court ?? $booking?->slot?->court;
        $sport = $court?->sport;
        $venue = $court?->venue;

        $remainingSlots = $room->getRemainingSlots();
        $isOrganizer = $room->isOrganizer($user);
        $isMember = $room->hasMember($user);
        $canAccessChat = $room->canAccessChat($user);
        $isUpcoming = $room->isUpcoming();
        $isBookingPaid = in_array(strtoupper((string) $booking?->status), ['PAID', 'CONFIRMED'], true);

        $myJoinRequest = JoinRequest::query()
            ->where('room_id', $room->id)
            ->where('user_id', $user->id)
            ->first();

        // Cek Skill Pemain dalam Room (distribusi level skill anggota + perbandingan kecocokan skill user)
        $skillDistribution = [];
        $memberSkillOrders = [];

        foreach ($room->members as $member) {
            $memberProfile = $member->user?->sportProfiles?->firstWhere('sport_id', $sport?->id);
            $skillLevel = $memberProfile?->skillLevel;
            $key = $skillLevel ? (string) $skillLevel->id : 'unset';

            if (! isset($skillDistribution[$key])) {
                $skillDistribution[$key] = [
                    'name' => $skillLevel?->name ?? 'Belum diatur',
                    'order' => $skillLevel?->level_order ?? 999,
                    'count' => 0,
                    'players' => [],
                ];
            }

            $skillDistribution[$key]['count']++;
            $skillDistribution[$key]['players'][] = $member->user?->name ?? 'Pemain';

            if ($skillLevel?->level_order !== null) {
                $memberSkillOrders[] = (int) $skillLevel->level_order;
            }
        }

        usort($skillDistribution, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        $mySportProfile = $sport
            ? UserSportProfile::query()
                ->with('skillLevel')
                ->where('user_id', $user->id)
                ->where('sport_id', $sport->id)
                ->first()
            : null;

        $skillCompatibility = $this->evaluateSkillCompatibility(
            $room->skillTarget,
            $mySportProfile?->skillLevel
        );

        $chatMessagesCount = 0;
        $recentMessages = collect();

        if ($canAccessChat) {
            $chatMessagesCount = $room->chatMessages()->count();
            $recentMessages = $room->chatMessages()
                ->with('sender')
                ->latest('id')
                ->limit(3)
                ->get()
                ->reverse()
                ->values();
        }

        $canRequestJoin = ! $isOrganizer
            && ! $isMember
            && $myJoinRequest === null
            && $room->status === 'OPEN'
            && $isBookingPaid
            && $isUpcoming
            && $remainingSlots > 0;

        return view('rooms.show', [
            'room' => $room,
            'booking' => $booking,
            'court' => $court,
            'sport' => $sport,
            'venue' => $venue,
            'remainingSlots' => $remainingSlots,
            'isOrganizer' => $isOrganizer,
            'isMember' => $isMember,
            'canAccessChat' => $canAccessChat,
            'isUpcoming' => $isUpcoming,
            'isBookingPaid' => $isBookingPaid,
            'myJoinRequest' => $myJoinRequest,
            'canRequestJoin' => $canRequestJoin,
            'skillDistribution' => $skillDistribution,
            'mySportProfile' => $mySportProfile,
            'skillCompatibility' => $skillCompatibility,
            'chatMessagesCount' => $chatMessagesCount,
            'recentMessages' => $recentMessages,
        ]);
    }

    /**
     * Compare the current player's self-rated skill level with the room's target skill level.
     *
     * @return array{status: string, label: string, detail: string}
     */
    private function evaluateSkillCompatibility(?SportSkillLevel $target, ?SportSkillLevel $userSkill): array
    {
        if (! $target) {
            return [
                'status' => 'open',
                'label' => 'Terbuka untuk Semua Level',
                'detail' => 'Room ini menerima pemain dari semua tingkatan skill.',
            ];
        }

        if (! $userSkill) {
            return [
                'status' => 'unset',
                'label' => 'Skill Olahraga Belum Diatur',
                'detail' => 'Target room ini adalah "'.$target->name.'". Kamu tetap dapat mengajukan request join dan menyertakan catatan pengalaman bermainmu.',
            ];
        }

        if ((int) $userSkill->level_order === (int) $target->level_order) {
            return [
                'status' => 'match',
                'label' => 'Cocok dengan Target Skill',
                'detail' => 'Level skill kamu ('.$userSkill->name.') sesuai dengan target room ('.$target->name.').',
            ];
        }

        if ((int) $userSkill->level_order > (int) $target->level_order) {
            return [
                'status' => 'above',
                'label' => 'Di Atas Target Skill',
                'detail' => 'Level skill kamu ('.$userSkill->name.') lebih tinggi dari target room ('.$target->name.'). Cocok untuk main santai sambil berbagi pengalaman.',
            ];
        }

        return [
            'status' => 'below',
            'label' => 'Di Bawah Target Skill',
            'detail' => 'Level skill kamu ('.$userSkill->name.') berada di bawah target room ('.$target->name.'). Pertimbangkan untuk menambahkan catatan saat mengajukan request join.',
        ];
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

            return Carbon::parse($dateStr.' '.$timeStr)->isFuture();
        }

        if ($booking->slot && $booking->slot->start_at) {
            return Carbon::parse($booking->slot->start_at)->isFuture();
        }

        return false;
    }
}
