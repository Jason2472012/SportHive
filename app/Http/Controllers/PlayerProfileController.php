<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayerProfileController extends Controller
{
    /**
     * Display a player's public community profile (skills per sport, rating summary, and recent reviews).
     */
    public function show(Request $request, User $user): View|JsonResponse
    {
        $user->load([
            'sportProfiles.sport',
            'sportProfiles.skillLevel',
            'ratingsReceived' => fn ($q) => $q->with(['rater', 'room'])->latest('created_at')->limit(5),
        ]);

        $joinedRoomsCount = $user->roomMemberships()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $user->id,
                'name' => $user->name,
                'initial' => strtoupper(mb_substr($user->name ?: 'P', 0, 1)),
                'photo_url' => $user->photo_url,
                'role' => $user->role,
                'rating_avg' => number_format((float) ($user->rating_avg ?? 0), 1),
                'rating_count' => (int) ($user->rating_count ?? 0),
                'joined_rooms_count' => $joinedRoomsCount,
                'member_since' => $user->created_at?->format('M Y') ?? '-',
                'profile_url' => route('players.show', $user),
                'sport_profiles' => $user->sportProfiles->map(fn ($profile) => [
                    'sport_name' => $profile->sport?->name ?? 'Olahraga',
                    'skill_name' => $profile->skillLevel?->name ?? 'Belum diatur',
                    'is_favorite' => (bool) $profile->is_favorite,
                ])->values(),
                'recent_ratings' => $user->ratingsReceived->map(fn ($rating) => [
                    'stars' => (int) $rating->stars,
                    'comment' => $rating->comment,
                    'rater_name' => $rating->rater?->name ?? 'Pemain',
                    'room_title' => $rating->room?->title ?? 'Sesi Bermain',
                    'created_at' => $rating->created_at?->format('d M Y') ?? '-',
                ])->values(),
            ]);
        }

        return view('players.show', [
            'player' => $user,
            'joinedRoomsCount' => $joinedRoomsCount,
        ]);
    }
}
