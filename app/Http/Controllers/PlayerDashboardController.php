<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\OpenRoom;
use App\Models\UserSportProfile;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayerDashboardController extends Controller
{
    /**
     * Tampilkan dashboard pemain (atau redirect ke dashboard sesuai role).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === 'SUPER_ADMIN') {
            return redirect()->route('superadmin.dashboard');
        }

        if ($user->role === 'VENUE_OWNER') {
            return redirect()->route('venueowner.dashboard');
        }

        $sportProfiles = UserSportProfile::query()
            ->where('user_id', $user->id)
            ->with(['sport', 'skillLevel'])
            ->get()
            ->sortByDesc('is_favorite');

        $bookings = Booking::query()
            ->where('user_id', $user->id)
            ->with(['slot.court.venue', 'slot.court.sport', 'court.venue', 'court.sport', 'openRoom'])
            ->latest('created_at')
            ->get();

        $activeBookings = $bookings->filter(function (Booking $b) {
            if (in_array(strtolower((string) $b->status), ['cancelled', 'expired'], true) || $b->isExpired()) {
                return false;
            }

            if ($b->isPendingPayment()) {
                return true;
            }

            $playDate = $b->booking_date ?? ($b->slot?->start_at ? Carbon::parse($b->slot->start_at)->toDateString() : null);

            return $playDate ? Carbon::parse($playDate)->endOfDay()->isFuture() : true;
        });

        $completedCount = $bookings->filter(fn (Booking $b) => strtolower((string) $b->status) === 'completed')->count();

        $myRooms = OpenRoom::query()
            ->where(function ($q) use ($user) {
                $q->whereHas('booking', fn ($bq) => $bq->where('user_id', $user->id))
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
            })
            ->with(['booking.slot.court.venue', 'booking.court.venue', 'booking.slot.court.sport', 'booking.court.sport'])
            ->withCount('members')
            ->latest('created_at')
            ->take(4)
            ->get();

        $stats = [
            'active_bookings' => $activeBookings->count(),
            'completed_bookings' => $completedCount,
            'open_rooms' => $myRooms->count(),
            'sports_count' => $sportProfiles->count(),
        ];

        return view('dashboard', [
            'user' => $user,
            'stats' => $stats,
            'sportProfiles' => $sportProfiles,
            'upcomingBookings' => $activeBookings->take(4),
            'myRooms' => $myRooms,
        ]);
    }
}
